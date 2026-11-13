<?php

declare(strict_types=1);

session_start();

header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Indicador.php';
require_once __DIR__ . '/../app/Models/Resultado.php';
require_once __DIR__ . '/../app/Models/Dashboard.php';
require_once __DIR__ . '/../app/Controllers/IndicadorController.php';
require_once __DIR__ . '/../app/Controllers/ResultadoController.php';
require_once __DIR__ . '/../app/Controllers/DashboardController.php';
require_once __DIR__ . '/../app/Controllers/ImportacaoController.php';
require_once __DIR__ . '/../app/Views/helpers.php';

try {
    $conexao = Database::conectar();
    $indicador = new Indicador($conexao);

    $controllerIndicadores = new IndicadorController($indicador);
    $controllerResultados = new ResultadoController(new Resultado($conexao), $indicador);
    $controllerDashboard = new DashboardController(new Dashboard($conexao), $indicador);
    $controllerImportacao = new ImportacaoController();

    $acao = $_GET['acao'] ?? 'index';
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // Rotas explícitas: não é possível chamar métodos arbitrários por URL.
    $rotas = [
        'index' => ['GET', $controllerDashboard, 'index'],
        'indicadores' => ['GET', $controllerIndicadores, 'index'],
        'novo' => ['GET', $controllerIndicadores, 'novo'],
        'salvar' => ['POST', $controllerIndicadores, 'salvar'],
        'novo-resultado' => ['GET', $controllerResultados, 'novo'],
        'salvar-resultado' => ['POST', $controllerResultados, 'salvar'],
        'importar' => ['GET', $controllerImportacao, 'pagina'],
        'validar-importacao' => ['POST', $controllerImportacao, 'validar'],
        'confirmar-importacao' => ['POST', $controllerImportacao, 'confirmar'],
    ];

    if (!is_string($acao) || !isset($rotas[$acao])) {
        http_response_code(404);
        echo 'Página não encontrada.';
    } elseif ($metodo !== $rotas[$acao][0]) {
        header('Allow: ' . $rotas[$acao][0]);
        http_response_code(405);
        echo 'Método HTTP não permitido.';
    } else {
        $controller = $rotas[$acao][1];
        $metodoController = $rotas[$acao][2];
        $controller->{$metodoController}();
    }
} catch (Throwable $erro) {
    error_log((string) $erro);
    http_response_code(503);
    echo 'Não foi possível processar a solicitação. Consulte: docker compose logs app';
}
