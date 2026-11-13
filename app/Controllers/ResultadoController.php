<?php

declare(strict_types=1);

final class ResultadoController
{
    public function __construct(
        private Resultado $modelo,
        private Indicador $indicadores
    ) {
    }

    public function novo(array $erros = [], array $valores = []): void
    {
        // Token independente do utilizado no formulario de indicadores.
        $_SESSION['csrf_resultado'] ??= bin2hex(random_bytes(32));

        $idPreSelecionado = $_GET['indicador'] ?? '';
        $valores += [
            'indicador_id' => is_string($idPreSelecionado) ? $idPreSelecionado : '',
            'competencia' => '',
            'meta' => '',
            'realizado' => '',
        ];

        $indicadores = $this->indicadores->listar();
        require __DIR__ . '/../Views/resultados/novo.php';
    }

    public function salvar(): void
    {
        $recebido = $_POST['csrf_token'] ?? null;
        $esperado = $_SESSION['csrf_resultado'] ?? '';

        if (
            !is_string($recebido)
            || !is_string($esperado)
            || $esperado === ''
            || !hash_equals($esperado, $recebido)
        ) {
            http_response_code(403);
            echo 'Formulário inválido ou expirado. Abra o formulário novamente.';
            return;
        }

        $valores = [
            'indicador_id' => self::campo('indicador_id'),
            'competencia' => self::campo('competencia'),
            'meta' => self::campo('meta'),
            'realizado' => self::campo('realizado'),
        ];

        $erros = [];

        $indicadorId = filter_var(
            $valores['indicador_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($indicadorId === false || !$this->modelo->indicadorExiste($indicadorId)) {
            $erros[] = 'Selecione um indicador válido.';
        }

        // Entrada do campo <input type="month"> no formato AAAA-MM.
        $competencia = null;
        if (preg_match('/^([0-9]{4})-(0[1-9]|1[0-2])$/D', $valores['competencia'], $partes)
            && (int) $partes[1] >= 1000
        ) {
            $competencia = $valores['competencia'] . '-01';
        } else {
            $erros[] = 'Informe a competência no formato AAAA-MM (ex.: 2026-11).';
        }

        $meta = self::normalizarDecimal($valores['meta']);
        $realizado = self::normalizarDecimal($valores['realizado']);

        if ($meta === null) {
            $erros[] = 'Informe uma meta válida, de 0 a 9999999999,99, com até 2 casas decimais.';
        }

        if ($realizado === null) {
            $erros[] = 'Informe um resultado válido, de 0 a 9999999999,99, com até 2 casas decimais.';
        }

        if ($erros !== []) {
            http_response_code(422);
            $this->novo($erros, $valores);
            return;
        }

        try {
            $this->modelo->criar($indicadorId, $competencia, $meta, $realizado);
        } catch (PDOException $erro) {
            // UNIQUE (indicador_id, competencia) ja existe no banco inicial.
            if ((int) ($erro->errorInfo[1] ?? 0) === 1062) {
                http_response_code(422);
                $this->novo(
                    ['Já existe um resultado para esse indicador nesse mês. Escolha outro mês.'],
                    $valores
                );
                return;
            }

            // Em caso de exclusao concorrente do indicador, a FK protege os dados.
            if ((int) ($erro->errorInfo[1] ?? 0) === 1452) {
                http_response_code(422);
                $this->novo(['O indicador selecionado não existe mais.'], $valores);
                return;
            }

            throw $erro;
        }

        // Post/Redirect/Get: evita duplicacao ao atualizar a pagina.
        unset($_SESSION['csrf_resultado']);
        header('Location: /?resultado_salvo=1', true, 303);
        exit;
    }

    private static function campo(string $nome): string
    {
        $valor = $_POST[$nome] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    /**
     * DECIMAL(12,2) aceita 10 digitos na parte inteira e 2 casas decimais.
     * Aceita virgula ou ponto, mas nunca separador de milhar.
     */
    private static function normalizarDecimal(string $valor): ?string
    {
        if (!preg_match('/^(?:0|[1-9][0-9]{0,9})(?:[.,][0-9]{1,2})?$/D', $valor)) {
            return null;
        }

        return str_replace(',', '.', $valor);
    }
}
