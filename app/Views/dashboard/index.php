<?php
/** @var array<int, array<string, mixed>> $indicadores */
/** @var array<int, array<string, mixed>> $resultados */
/** @var list<string> $erros */
/** @var list<array{rotulo:string, valor:string}> $cartoes */
/** @var string $filtroIndicador */
/** @var string $filtroInicio */
/** @var string $filtroFim */
/** @var string $jsonGrafico */
/** @var bool $salvo */
/** @var bool $resultadoSalvo */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel educacional para acompanhamento de metas e resultados mensais.">
    <title>Dashboard | Painel de Performance Corporativa</title>
    <link rel="stylesheet" href="/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script src="/js/dashboard.js" defer></script>
</head>
<body>
<main class="dashboard">
    <header class="topo cabecalho-dashboard">
        <div>
            <p class="eyebrow">Acompanhamento corporativo</p>
            <h1>Painel de Performance Corporativa</h1>
            <p>Metas, resultados e evolução mensal</p>
        </div>
        <nav class="acoes" aria-label="Ações do painel">
            <a href="/?acao=importar" class="botao botao-secundario">Importar CSV</a>
            <a href="/?acao=novo" class="botao botao-secundario">+ Novo indicador</a>
            <a href="/?acao=novo-resultado" class="botao">+ Registrar resultado</a>
        </nav>
    </header>

    <nav class="navegacao-interna" aria-label="Seções do dashboard">
        <a href="#titulo-filtros">Filtros</a>
        <a href="#titulo-resumo">Indicadores-chave</a>
        <a href="#titulo-grafico">Gráfico comparativo</a>
        <a href="#titulo-resultados">Resultados mensais</a>
        <a href="#titulo-indicadores">Cadastros</a>
    </nav>

    <?php if ($salvo): ?>
        <div class="aviso sucesso" role="status">Indicador cadastrado com sucesso.</div>
    <?php endif; ?>
    <?php if ($resultadoSalvo): ?>
        <div class="aviso sucesso" role="status">Meta e resultado mensal registrados com sucesso.</div>
    <?php endif; ?>

    <section class="bloco" aria-labelledby="titulo-filtros">
        <div class="linha-titulo">
            <div>
                <h2 id="titulo-filtros">Filtros</h2>
                <p class="muted">Selecione um indicador e/ou um intervalo de competências.</p>
            </div>
        </div>

        <?php if ($erros !== []): ?>
            <div class="aviso erro" role="alert">
                <strong>Corrija os filtros:</strong>
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= escapar($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="get" action="/" class="filtros">
            <div class="campo-filtro">
                <label for="filtro-indicador">Indicador</label>
                <select id="filtro-indicador" name="indicador">
                    <option value="">Todos os indicadores</option>
                    <?php foreach ($indicadores as $item): ?>
                        <option
                            value="<?= (int) $item['id'] ?>"
                            <?= (string) $item['id'] === $filtroIndicador ? 'selected' : '' ?>
                        ><?= escapar((string) $item['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo-filtro">
                <label for="filtro-inicio">De</label>
                <input id="filtro-inicio" name="inicio" type="month" value="<?= escapar($filtroInicio) ?>">
            </div>
            <div class="campo-filtro">
                <label for="filtro-fim">Até</label>
                <input id="filtro-fim" name="fim" type="month" value="<?= escapar($filtroFim) ?>">
            </div>
            <div class="botoes-filtro">
                <button type="submit" class="botao">Aplicar filtros</button>
                <a href="/" class="limpar-filtros">Limpar</a>
            </div>
        </form>
    </section>

    <section class="resumo-section" aria-labelledby="titulo-resumo">
        <div class="linha-titulo">
            <h2 id="titulo-resumo">Visão geral</h2>
            <span class="muted"><?= count($resultados) ?> registro(s) no período</span>
        </div>
        <div class="kpi-grid">
            <?php foreach ($cartoes as $cartao): ?>
                <article class="kpi-card">
                    <p class="kpi-label"><?= escapar($cartao['rotulo']) ?></p>
                    <p class="kpi-numero"><?= escapar($cartao['valor']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="bloco" aria-labelledby="titulo-grafico">
        <div class="linha-titulo">
            <div>
                <h2 id="titulo-grafico">Meta x Realizado</h2>
                <p class="muted">
                    <?php if (count($resultados) > 12): ?>
                        Exibindo no gráfico os 12 registros mais recentes do filtro; a tabela abaixo contém todos.
                    <?php else: ?>
                        Comparação dos registros encontrados no filtro.
                    <?php endif; ?>
                </p>
            </div>
            <div class="legenda-grafico" aria-label="Legenda do gráfico">
                <span><i class="legenda-cor cor-meta" aria-hidden="true"></i> Meta</span>
                <span><i class="legenda-cor cor-realizado" aria-hidden="true"></i> Realizado</span>
            </div>
        </div>

        <div class="grafico-scroll" id="grafico-container">
            <p class="estado-grafico muted" id="estado-grafico" role="status">
                A comparação será exibida aqui. Os valores também estão disponíveis na tabela abaixo.
            </p>
            <canvas
                id="grafico-meta-realizado"
                role="img"
                aria-label="Gráfico horizontal que compara meta e realizado por indicador e competência."
                aria-describedby="descricao-grafico"
            ></canvas>
            <span class="sr-only" id="descricao-grafico">Os valores detalhados podem ser consultados na tabela de resultados mensais.</span>
        </div>
        
        <script type="application/json" id="dados-grafico"><?= $jsonGrafico ?></script>
    </section>

    <section class="bloco" aria-labelledby="titulo-resultados">
        <div class="linha-titulo">
            <h2 id="titulo-resultados">Resultados mensais</h2>
            <a href="/?acao=novo-resultado" class="link-acao">Registrar outro mês</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th scope="col">Indicador</th>
                    <th scope="col">Competência</th>
                    <th scope="col">Meta</th>
                    <th scope="col">Realizado</th>
                    <th scope="col">Variação</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultados as $item): ?>
                    <tr>
                        <td><?= escapar((string) $item['indicador']) ?></td>
                        <td><?= escapar((string) $item['competencia']) ?></td>
                        <td class="numerico"><?= number_format((float) $item['meta'], 2, ',', '.') ?></td>
                        <td class="numerico"><?= number_format((float) $item['realizado'], 2, ',', '.') ?></td>
                        <td class="numerico">
                            <?= $item['variacao'] === null
                                ? 'N/A'
                                : number_format((float) $item['variacao'], 1, ',', '.') . '%' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($resultados === []): ?>
                    <tr>
                        <td colspan="5">
                            <?= $erros === []
                                ? 'Nenhum resultado encontrado para os filtros selecionados.'
                                : 'Corrija os filtros acima para consultar os resultados.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="bloco" aria-labelledby="titulo-indicadores">
        <div class="linha-titulo">
            <h2 id="titulo-indicadores">Indicadores cadastrados (<?= count($indicadores) ?>)</h2>
            <a href="/?acao=novo" class="link-acao">Adicionar indicador</a>
        </div>
        <p class="muted">Um indicador pode existir mesmo sem resultados mensais.</p>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th scope="col">Nome</th><th scope="col">Descrição</th><th scope="col">Ação</th></tr>
                </thead>
                <tbody>
                <?php foreach ($indicadores as $item): ?>
                    <tr>
                        <td><?= escapar((string) $item['nome']) ?></td>
                        <td><?= escapar((string) ($item['descricao'] ?? '—')) ?></td>
                        <td>
                            <a class="link-acao" href="/?acao=novo-resultado&amp;indicador=<?= (int) $item['id'] ?>">
                                Registrar mês
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($indicadores === []): ?>
                    <tr><td colspan="3">Nenhum indicador cadastrado ainda.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
