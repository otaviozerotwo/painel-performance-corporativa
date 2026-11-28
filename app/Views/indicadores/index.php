<?php
/** @var array<int, array<string, mixed>> $indicadores */
/** @var array<int, array<string, mixed>> $resultados */
/** @var bool $salvo */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel de Performance Corporativa</title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<main class="dashboard">
    <header class="topo cabecalho-dashboard">
        <div>
            <p class="eyebrow">Administração de dados</p>
            <h1>Painel de Performance Corporativa</h1>
            <p>PHP 8.2 + MySQL + MVC | Dados fictícios para estudo</p>
        </div>
        <div class="acoes">
            <a href="/" class="botao botao-secundario">Ver dashboard</a>
            <a href="/?acao=novo" class="botao">+ Novo indicador</a>
            <a href="/?acao=novo-resultado" class="botao">+ Registrar resultado</a>
        </div>
    </header>

    <?php if ($salvo): ?>
        <div class="aviso sucesso" role="status">Indicador cadastrado com sucesso.</div>
    <?php endif; ?>

    <?php if (($_GET['resultado_salvo'] ?? '') === '1'): ?>
        <div class="aviso sucesso" role="status">Meta e resultado mensal registrados com sucesso.</div>
    <?php endif; ?>

    <section class="bloco" aria-labelledby="titulo-indicadores">
        <div class="linha-titulo">
            <h2 id="titulo-indicadores">Indicadores cadastrados (<?= count($indicadores) ?>)</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>ID</th><th>Nome</th><th>Descrição</th><th>Ação</th></tr>
                </thead>
                <tbody>
                <?php foreach ($indicadores as $indicador): ?>
                    <tr>
                        <td><?= (int) $indicador['id'] ?></td>
                        <td><?= escapar((string) $indicador['nome']) ?></td>
                        <td><?= escapar((string) ($indicador['descricao'] ?? '—')) ?></td>
                        <td><a class="link-acao" href="/?acao=novo-resultado&amp;indicador=<?= (int) $indicador['id'] ?>">Registrar mês</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($indicadores === []): ?>
                    <tr><td colspan="4">Nenhum indicador cadastrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="bloco" aria-labelledby="titulo-resultados">
        <div class="linha-titulo">
            <h2 id="titulo-resultados">Resultados mensais</h2>
        </div>
        <p class="muted">Cada indicador pode ter um resultado por mês. A variação é (realizado − meta) ÷ meta × 100; se a meta for 0, exibimos N/A.</p>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Indicador</th><th>Mês</th><th>Meta</th><th>Realizado</th><th>Variação</th></tr>
                </thead>
                <tbody>
                <?php foreach ($resultados as $item): ?>
                    <tr>
                        <td><?= escapar((string) $item['nome']) ?></td>
                        <td><?= escapar((string) $item['competencia']) ?></td>
                        <td><?= number_format((float) $item['meta'], 2, ',', '.') ?></td>
                        <td><?= number_format((float) $item['realizado'], 2, ',', '.') ?></td>
                        <td>
                            <?= $item['variacao'] === null ? 'N/A' : number_format((float) $item['variacao'], 1, ',', '.') . '%' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($resultados === []): ?>
                    <tr><td colspan="5">Nenhum resultado registrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <p class="muted">Todos os dados exibidos são simulados, para fins educacionais.</p>
</main>
</body>
</html>
