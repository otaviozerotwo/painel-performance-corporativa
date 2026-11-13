<?php

declare(strict_types=1);

/**
 * Controla o upload (PHP) e solicita a validação/importação ao Python
 * exclusivamente pela rede privada do Docker Compose.
 *
 * Aplicação didática LOCAL sem login: não publicar na internet.
 */
final class ImportacaoController
{
    private const TAMANHO_MAXIMO = 2000000; // 2 MB
    private const PADRAO_ARQUIVO = '/^[a-f0-9]{32}\.csv$/D';

    public function pagina(array $erros = []): void
    {
        $_SESSION['csrf_importacao'] ??= bin2hex(random_bytes(32));
        $previa = $_SESSION['previa_importacao'] ?? null;
        $mensagem = $_SESSION['mensagem_importacao'] ?? null;
        unset($_SESSION['mensagem_importacao']);
        require __DIR__ . '/../Views/importacao/index.php';
    }

    public function validar(): void
    {
        if (!$this->tokenValido()) {
            http_response_code(403);
            $this->pagina(['Sessão expirada. Atualize a página e tente novamente.']);
            return;
        }

        if (!isset($_FILES['arquivo']) || !is_array($_FILES['arquivo'])) {
            http_response_code(422);
            $this->pagina(['Selecione um arquivo CSV para importar.']);
            return;
        }
        $arquivo = $_FILES['arquivo'];
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erro !== UPLOAD_ERR_OK) {
            http_response_code(422);
            $this->pagina(['Não foi possível receber o arquivo. Confirme que é um CSV de até 2 MB.']);
            return;
        }

        $nomeOriginal = $arquivo['name'] ?? '';
        $caminhoOriginal = $arquivo['tmp_name'] ?? '';
        $tamanho = $arquivo['size'] ?? null;
        if (!is_string($nomeOriginal)
            || !preg_match('/\.csv$/iD', $nomeOriginal)
            || !is_string($caminhoOriginal)
            || !is_int($tamanho)
            || $tamanho < 1
            || $tamanho > self::TAMANHO_MAXIMO
            || !is_uploaded_file($caminhoOriginal)
        ) {
            http_response_code(422);
            $this->pagina(['Arquivo inválido. Envie um CSV UTF-8 com extensão .csv (máximo 2 MB).']);
            return;
        }

        $pasta = $this->pastaPrivada();
        // Evita acúmulo de arquivos locais abandonados após fechar o navegador.
        foreach (glob($pasta . '/*.csv') ?: [] as $antigo) {
            if (is_file($antigo) && filemtime($antigo) < time() - 86400) {
                @unlink($antigo);
            }
        }

        $novoNome = bin2hex(random_bytes(16)) . '.csv';
        $destino = $pasta . '/' . $novoNome;
        if (!move_uploaded_file($caminhoOriginal, $destino)) {
            throw new RuntimeException('Não foi possível salvar o CSV em diretório privado.');
        }
        chmod($destino, 0600);

        try {
            $retorno = $this->solicitarPython($destino, 'previa');
        } catch (RuntimeException $falha) {
            @unlink($destino);
            http_response_code(503);
            $this->pagina(['Serviço Python indisponível. Verifique: docker compose logs importer']);
            return;
        }

        if (($retorno['ok'] ?? false) !== true) {
            @unlink($destino);
            http_response_code(422);
            $this->pagina($this->errosDoServico($retorno));
            return;
        }

        $pendente = $_SESSION['arquivo_importacao'] ?? null;
        if (is_string($pendente) && preg_match(self::PADRAO_ARQUIVO, $pendente)) {
            @unlink($pasta . '/' . $pendente);
        }
        $_SESSION['arquivo_importacao'] = $novoNome;
        $_SESSION['previa_importacao'] = $retorno;

        // Voltar à página via GET mantém um fluxo de formulários mais previsível.
        header('Location: /?acao=importar', true, 303);
        exit;
    }

    public function confirmar(): void
    {
        if (!$this->tokenValido()) {
            http_response_code(403);
            $this->pagina(['Sessão expirada. Atualize a página e tente novamente.']);
            return;
        }
        $arquivo = $_SESSION['arquivo_importacao'] ?? null;
        if (!is_string($arquivo) || !preg_match(self::PADRAO_ARQUIVO, $arquivo)) {
            http_response_code(422);
            $this->pagina(['Envie e valide um CSV antes de confirmar.']);
            return;
        }
        $caminho = $this->pastaPrivada() . '/' . $arquivo;
        if (!is_file($caminho)) {
            unset($_SESSION['arquivo_importacao'], $_SESSION['previa_importacao']);
            http_response_code(422);
            $this->pagina(['Arquivo temporário expirou. Envie o CSV novamente.']);
            return;
        }

        try {
            $retorno = $this->solicitarPython($caminho, 'aplicar');
        } catch (RuntimeException $falha) {
            http_response_code(503);
            $this->pagina(['Serviço Python indisponível. Nenhuma confirmação foi recebida; faça uma nova prévia antes de tentar novamente.']);
            return;
        }

        if (($retorno['ok'] ?? false) !== true) {
            // O Python executa ROLLBACK em caso de falha ou conflito.
            unset($_SESSION['arquivo_importacao'], $_SESSION['previa_importacao']);
            @unlink($caminho);
            http_response_code(422);
            $this->pagina(array_merge(
                ['A prévia deixou de ser válida. Envie novamente o arquivo após corrigir os problemas.'],
                $this->errosDoServico($retorno)
            ));
            return;
        }

        @unlink($caminho);
        unset($_SESSION['arquivo_importacao'], $_SESSION['previa_importacao']);
        // Token de formulário é rotacionado depois da confirmação.
        unset($_SESSION['csrf_importacao']);
        $_SESSION['mensagem_importacao'] = sprintf(
            'Importação concluída: %d novo(s) resultado(s) gravado(s), %d registro(s) idêntico(s) ignorado(s).',
            (int) ($retorno['novos'] ?? 0),
            (int) ($retorno['identicos'] ?? 0)
        );
        header('Location: /?acao=importar', true, 303);
        exit;
    }

    private function tokenValido(): bool
    {
        $esperado = $_SESSION['csrf_importacao'] ?? null;
        $recebido = $_POST['csrf_token'] ?? null;
        return is_string($esperado)
            && $esperado !== ''
            && is_string($recebido)
            && hash_equals($esperado, $recebido);
    }

    private function pastaPrivada(): string
    {
        $pasta = dirname(__DIR__, 2) . '/storage/importacoes';
        if (!is_dir($pasta) && !mkdir($pasta, 0700, true) && !is_dir($pasta)) {
            throw new RuntimeException('Diretório privado indisponível.');
        }
        return $pasta;
    }

    private function solicitarPython(string $caminho, string $rota): array
    {
        $url = rtrim(getenv('IMPORTER_URL') ?: 'http://importer:8000', '/');
        $conteudo = file_get_contents($caminho);
        if (!is_string($conteudo)) {
            throw new RuntimeException('Falha de leitura do arquivo.');
        }
        $contexto = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: text/csv; charset=utf-8\r\n",
            'content' => $conteudo,
            'timeout' => 25,
            'ignore_errors' => true,
        ]]);
        $resposta = @file_get_contents($url . '/' . $rota, false, $contexto);
        if (!is_string($resposta)) {
            throw new RuntimeException('Falha de comunicação com Python.');
        }
        $dados = json_decode($resposta, true);
        if (!is_array($dados) || !isset($dados['ok']) || !is_bool($dados['ok'])) {
            throw new RuntimeException('Resposta inesperada do serviço Python.');
        }
        return $dados;
    }

    private function errosDoServico(array $resposta): array
    {
        $erros = $resposta['erros'] ?? [];
        if (!is_array($erros)) {
            return ['O serviço de importação rejeitou o arquivo.'];
        }
        $mensagens = array_values(array_filter(
            array_slice($erros, 0, 20),
            static fn ($valor): bool => is_string($valor)
        ));
        return $mensagens ?: ['O serviço de importação rejeitou o arquivo.'];
    }
}
