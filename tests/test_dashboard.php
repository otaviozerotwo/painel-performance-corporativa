<?php

declare(strict_types=1);

/**
 * Simulam linhas retornadas pelo PDO para exercitar filtros e KPIs.
 *
 * Execute: php tests/test_dashboard.php
 */
require_once __DIR__ . '/../app/Models/Dashboard.php';
require_once __DIR__ . '/../app/Models/Indicador.php';
require_once __DIR__ . '/../app/Controllers/DashboardController.php';
require_once __DIR__ . '/../app/Views/helpers.php';

final class PdoMemoria extends PDO
{
    public array $indicadores = [
        ['id' => 1, 'nome' => 'Atendimentos', 'descricao' => '', 'criado_em' => '2026-10-01'],
        ['id' => 2, 'nome' => 'Cadastros', 'descricao' => '', 'criado_em' => '2026-10-01'],
    ];

    public array $resultados = [
        ['id' => 1, 'indicador_id' => 1, 'indicador' => 'Atendimentos',
            'competencia' => '11/2026', 'mes' => '2026-11',
            'meta' => '550.00', 'realizado' => '510.00', 'variacao' => '-7.3'],
        ['id' => 2, 'indicador_id' => 2, 'indicador' => 'Cadastros',
            'competencia' => '11/2026', 'mes' => '2026-11',
            'meta' => '220.00', 'realizado' => '235.00', 'variacao' => '6.8'],
        ['id' => 3, 'indicador_id' => 1, 'indicador' => 'Atendimentos',
            'competencia' => '10/2026', 'mes' => '2026-10',
            'meta' => '500.00', 'realizado' => '535.00', 'variacao' => '7.0'],
        ['id' => 4, 'indicador_id' => 2, 'indicador' => 'Cadastros',
            'competencia' => '10/2026', 'mes' => '2026-10',
            'meta' => '200.00', 'realizado' => '218.00', 'variacao' => '9.0'],
    ];

    public int $quantidadeQueriesResultados = 0;
    public ?ComandoMemoria $ultimoComando = null;

    public function __construct()
    {
        // Sem abertura de conexão real.
    }

    public function query(
        string $query,
        ?int $fetchMode = null,
        mixed ...$fetchModeArgs
    ): PDOStatement|false {
        return new ComandoMemoria($this, true);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->quantidadeQueriesResultados++;
        $this->ultimoComando = new ComandoMemoria($this, false, $query);
        return $this->ultimoComando;
    }
}

final class ComandoMemoria extends PDOStatement
{
    public array $parametros = [];

    public function __construct(
        private PdoMemoria $pdo,
        private bool $consultaIndicadores,
        public string $sql = ''
    ) {
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->parametros[(string) $param] = $value;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if ($this->consultaIndicadores) {
            return $this->pdo->indicadores;
        }

        return array_values(array_filter(
            $this->pdo->resultados,
            function (array $linha): bool {
                $filtros = $this->parametros;
                if (isset($filtros[':indicador_id'])
                    && $linha['indicador_id'] !== $filtros[':indicador_id']) {
                    return false;
                }
                if (isset($filtros[':inicio'])
                    && $linha['mes'] < substr($filtros[':inicio'], 0, 7)) {
                    return false;
                }
                if (isset($filtros[':fim'])
                    && $linha['mes'] > substr($filtros[':fim'], 0, 7)) {
                    return false;
                }
                return true;
            }
        ));
    }
}

function verificar(bool $condicao, string $mensagem): void
{
    if (!$condicao) {
        throw new RuntimeException('FALHOU: ' . $mensagem);
    }
    echo "OK — {$mensagem}\n";
}

function renderizar(PdoMemoria $pdo, array $get): string
{
    $_GET = $get;
    $controller = new DashboardController(new Dashboard($pdo), new Indicador($pdo));
    ob_start();
    $controller->index();
    return (string) ob_get_clean();
}

$pdo = new PdoMemoria();

$html = renderizar($pdo, []);
verificar(str_contains($html, 'Registros filtrados'), 'Cartões gerais quando não há indicador selecionado');
verificar(str_contains($html, '4 registro(s)'), 'Total de quatro registros fictícios');
verificar(str_contains($html, '75,0%'), 'Percentual de três em quatro resultados >= meta');
verificar(str_contains($html, 'dados-grafico'), 'JSON de dados do gráfico na View');
verificar(str_contains($html, 'Indicadores cadastrados (2)'), 'Indicadores sem perda de dados');

$html = renderizar($pdo, ['indicador' => '1', 'inicio' => '2026-10', 'fim' => '2026-11']);
verificar(str_contains($html, '1.050,00'), 'Meta acumulada do indicador selecionado');
verificar(str_contains($html, '1.045,00'), 'Realizado acumulado do indicador selecionado');
verificar(str_contains($html, '-0,5%'), 'Variação acumulada de -0,5%');
verificar(str_contains($html, '2 registro(s)'), 'Filtro por indicador e período aplicado');
verificar(($pdo->ultimoComando?->parametros[':indicador_id'] ?? null) === 1, 'PDO vincula indicador como ID inteiro');
verificar(($pdo->ultimoComando?->parametros[':inicio'] ?? null) === '2026-10-01', 'PDO vincula o primeiro dia do mês inicial');
verificar(($pdo->ultimoComando?->parametros[':fim'] ?? null) === '2026-11-01', 'PDO vincula o primeiro dia do mês final');

$anterior = $pdo->quantidadeQueriesResultados;
$html = renderizar($pdo, ['inicio' => '2026-12', 'fim' => '2026-10']);
verificar(str_contains($html, 'mês inicial não pode ser posterior'), 'Período invertido recebe erro');
verificar($pdo->quantidadeQueriesResultados === $anterior, 'SQL não é executado com período inválido');

$anterior = $pdo->quantidadeQueriesResultados;
$html = renderizar($pdo, ['indicador' => ['1']]);
verificar(str_contains($html, 'formato inválido'), 'Filtro GET em formato de array rejeitado');
verificar($pdo->quantidadeQueriesResultados === $anterior, 'SQL não é executado com tipo de filtro inválido');

$html = renderizar($pdo, ['inicio' => '2027-01']);
verificar(str_contains($html, 'Nenhum resultado encontrado'), 'Estado vazio tratado sem erro');

$pdo->resultados = [
    ['id' => 5, 'indicador_id' => 1, 'indicador' => 'Atendimentos',
        'competencia' => '12/2026', 'mes' => '2026-12',
        'meta' => '0.00', 'realizado' => '12.00', 'variacao' => null],
];
$html = renderizar($pdo, ['indicador' => '1']);
verificar(str_contains($html, 'N/A'), 'Variação acumulada mostra N/A quando meta total zero');

echo "\nTodos os testes isolados passaram.\n";
