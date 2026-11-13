<?php

declare(strict_types=1);

final class DashboardController
{
    public function __construct(
        private Dashboard $modelo,
        private Indicador $indicadores
    ) {
    }

    public function index(): void
    {
        $indicadores = $this->indicadores->listar();

        $filtroIndicador = self::lerFiltro('indicador');
        $filtroInicio = self::lerFiltro('inicio');
        $filtroFim = self::lerFiltro('fim');
        $erros = [];
        foreach (['indicador', 'inicio', 'fim'] as $campo) {
            if (isset($_GET[$campo]) && !is_string($_GET[$campo])) {
                $erros[] = 'O filtro ' . $campo . ' tem um formato inválido.';
            }
        }
        $indicadorId = null;

        if ($filtroIndicador !== '') {
            $id = filter_var(
                $filtroIndicador,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $idsValidos = array_map(
                static fn (array $item): int => (int) $item['id'],
                $indicadores
            );
            if ($id === false || !in_array($id, $idsValidos, true)) {
                $erros[] = 'Selecione um indicador existente.';
            } else {
                $indicadorId = $id;
            }
        }

        if ($filtroInicio !== '' && !self::mesValido($filtroInicio)) {
            $erros[] = 'Informe um mês inicial válido (AAAA-MM).';
        }
        if ($filtroFim !== '' && !self::mesValido($filtroFim)) {
            $erros[] = 'Informe um mês final válido (AAAA-MM).';
        }
        if (
            $erros === []
            && $filtroInicio !== ''
            && $filtroFim !== ''
            && $filtroInicio > $filtroFim
        ) {
            $erros[] = 'O mês inicial não pode ser posterior ao mês final.';
        }

        // Com filtros inválidos, não realizamos a consulta:
        // o usuário corrige os campos em vez de receber dados inesperados.
        $resultados = $erros === []
            ? $this->modelo->listarResultados(
                $indicadorId,
                $filtroInicio === '' ? null : $filtroInicio,
                $filtroFim === '' ? null : $filtroFim
            )
            : [];

        $quantidade = count($resultados);
        $acimaDaMeta = 0;
        $idsComResultado = [];
        $totalMetaCentavos = 0;
        $totalRealizadoCentavos = 0;

        foreach ($resultados as $resultado) {
            $idsComResultado[(int) $resultado['indicador_id']] = true;

            // A comparação trata cada registro separadamente.
            // O significado de ">= meta" depende do tipo de indicador.
            if ((float) $resultado['realizado'] >= (float) $resultado['meta']) {
                $acimaDaMeta++;
            }

            // DECIMAL do MySQL retorna string: somamos centavos como inteiros
            // para não acumular imprecisão de ponto flutuante na soma.
            if ($indicadorId !== null) {
                $totalMetaCentavos += self::emCentavos((string) $resultado['meta']);
                $totalRealizadoCentavos += self::emCentavos((string) $resultado['realizado']);
            }
        }

        if ($indicadorId === null) {
            $cartoes = [
                ['rotulo' => 'Registros filtrados', 'valor' => (string) $quantidade],
                ['rotulo' => 'Indicadores com dados', 'valor' => (string) count($idsComResultado)],
                ['rotulo' => 'Resultados ≥ meta', 'valor' => (string) $acimaDaMeta],
                [
                    'rotulo' => 'Percentual ≥ meta',
                    'valor' => $quantidade === 0
                        ? 'N/A'
                        : number_format($acimaDaMeta * 100 / $quantidade, 1, ',', '.') . '%',
                ],
            ];
        } else {
            $variacaoTotal = $totalMetaCentavos === 0
                ? 'N/A'
                : number_format(
                    100 * ($totalRealizadoCentavos - $totalMetaCentavos) / $totalMetaCentavos,
                    1,
                    ',',
                    '.'
                ) . '%';

            $cartoes = [
                ['rotulo' => 'Meta acumulada', 'valor' => self::formatarCentavos($totalMetaCentavos)],
                ['rotulo' => 'Realizado acumulado', 'valor' => self::formatarCentavos($totalRealizadoCentavos)],
                ['rotulo' => 'Variação acumulada', 'valor' => $variacaoTotal],
                ['rotulo' => 'Meses registrados', 'valor' => (string) $quantidade],
            ];
        }

        // O gráfico mostra só 12 registros recentes; a tabela lista todos.
        // Invertemos para a leitura do mais antigo ao mais recente.
        $ultimos = array_reverse(array_slice($resultados, 0, 12));
        $dadosGrafico = array_map(
            static fn (array $linha): array => [
                'indicador' => (string) $linha['indicador'],
                'mes' => (string) $linha['competencia'],
                'meta' => (float) $linha['meta'],
                'realizado' => (float) $linha['realizado'],
            ],
            $ultimos
        );

        $jsonGrafico = json_encode(
            $dadosGrafico,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
        if ($jsonGrafico === false) {
            $jsonGrafico = '[]';
        }

        $salvo = ($_GET['salvo'] ?? '') === '1';
        $resultadoSalvo = ($_GET['resultado_salvo'] ?? '') === '1';

        require __DIR__ . '/../Views/dashboard/index.php';
    }

    /**
     * Evita erro ao receber ?inicio[]=valor ou outros tipos não escalares.
     * A interface escapa toda entrada antes de devolvê-la ao HTML.
     */
    private static function lerFiltro(string $chave): string
    {
        $valor = $_GET[$chave] ?? '';
        return is_string($valor) ? trim($valor) : '';
    }

    private static function mesValido(string $mes): bool
    {
        return (bool) preg_match(
            '/^(1[0-9]{3}|[2-9][0-9]{3})-(0[1-9]|1[0-2])$/D',
            $mes
        );
    }

    private static function emCentavos(string $numero): int
    {
        // Entrada vem exclusivamente de DECIMAL(12,2) do MySQL.
        [$inteiro, $decimal] = array_pad(explode('.', $numero, 2), 2, '0');
        return ((int) $inteiro * 100) + (int) str_pad($decimal, 2, '0');
    }

    private static function formatarCentavos(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
