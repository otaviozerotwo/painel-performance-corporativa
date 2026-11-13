<?php

declare(strict_types=1);

final class IndicadorController
{
    public function __construct(private Indicador $modelo)
    {
    }

    public function index(): void
    {
        $indicadores = $this->modelo->listar();
        $resultados = $this->modelo->listarResultados();
        $salvo = ($_GET['salvo'] ?? '') === '1';

        require __DIR__ . '/../Views/indicadores/index.php';
    }

    public function novo(array $erros = [], array $valores = []): void
    {
        // O token vincula o envio do formulário à sessão do navegador.
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        $valores += ['nome' => '', 'descricao' => ''];

        require __DIR__ . '/../Views/indicadores/novo.php';
    }

    public function salvar(): void
    {
        $tokenRecebido = $_POST['csrf_token'] ?? null;
        $tokenEsperado = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($tokenRecebido) ||
            !is_string($tokenEsperado) ||
            $tokenEsperado === '' ||
            !hash_equals($tokenEsperado, $tokenRecebido)
        ) {
            http_response_code(403);
            echo 'Formulário expirado ou inválido. Volte à página de cadastro e tente novamente.';
            return;
        }

        $nome = isset($_POST['nome']) && is_string($_POST['nome'])
            ? trim($_POST['nome'])
            : '';
        $descricao = isset($_POST['descricao']) && is_string($_POST['descricao'])
            ? trim($_POST['descricao'])
            : '';

        $erros = [];

        if ($nome === '') {
            $erros[] = 'Informe o nome do indicador.';
        } elseif (self::tamanho($nome) > 120) {
            $erros[] = 'O nome deve ter no máximo 120 caracteres.';
        }

        if (self::tamanho($descricao) > 255) {
            $erros[] = 'A descrição deve ter no máximo 255 caracteres.';
        }

        if ($erros !== []) {
            http_response_code(422);
            $this->novo($erros, ['nome' => $nome, 'descricao' => $descricao]);
            return;
        }

        $this->modelo->criar($nome, $descricao === '' ? null : $descricao);

        // PRG (Post/Redirect/Get) evita inserir novamente ao atualizar a página.
        unset($_SESSION['csrf_token']);
        header('Location: /?salvo=1', true, 303);
        exit;
    }

    private static function tamanho(string $texto): int
    {
        // Conta caracteres Unicode, incluindo letras acentuadas.
        $quantidade = preg_match_all('/./us', $texto);
        return $quantidade === false ? PHP_INT_MAX : $quantidade;
    }
}
