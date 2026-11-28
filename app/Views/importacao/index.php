<?php
/** @var list<string> $erros */
/** @var ?array<string,mixed> $previa */
/** @var ?string $mensagem */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Importar CSV | Painel de Performance Corporativa</title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<main class="importacao-page">
    <a href="/" class="voltar">← Voltar ao dashboard</a>
    <header class="intro-pagina">
        <p class="eyebrow">Entrada de dados</p>
        <h1>Importar resultados por CSV</h1>
        <p>Simule o recebimento mensal de resultados extraídos de outro sistema. Primeiro valide o arquivo; depois confirme a gravação.</p>
    </header>

    <?php if (is_string($mensagem)): ?>
        <div class="aviso sucesso" role="status">
            <?= escapar($mensagem) ?> <a href="/">Ver dashboard</a>
        </div>
    <?php endif; ?>

    <?php if ($erros !== []): ?>
        <div class="aviso erro" role="alert">
            <strong>Corrija antes de importar:</strong>
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= escapar($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="bloco">
        <h2>1. Selecione o CSV</h2>
        <p class="muted">Use arquivo com ponto e vírgula (;), cabeçalho e indicadores já cadastrados. Limite: 2 MB / 5.000 linhas.</p>
        <div class="table-wrap">
            <table class="tabela-formato">
                <thead><tr><th>indicador</th><th>competencia</th><th>meta</th><th>realizado</th></tr></thead>
                <tbody><tr><td>Atendimentos</td><td>2026-07</td><td>410</td><td>420</td></tr></tbody>
            </table>
        </div>
        
        <form class="formulario formulario-importacao" action="/?acao=validar-importacao" method="post" enctype="multipart/form-data" accept-charset="UTF-8">
            <input type="hidden" name="csrf_token" value="<?= escapar((string) $_SESSION['csrf_importacao']) ?>">
            <div class="campo-formulario">
                <label for="arquivo">Arquivo CSV</label>
                <input id="arquivo" type="file" name="arquivo" accept=".csv,text/csv" required>
            </div>
            <div class="acoes formulario-acoes">
                <button type="submit" class="botao">Validar e visualizar prévia</button>
                <span class="muted">Nenhum registro é gravado neste passo.</span>
            </div>
        </form>
    </section>

    <?php if (is_array($previa) && ($previa['ok'] ?? false) === true): ?>
    <section class="bloco" aria-labelledby="titulo-previa">
        <h2 id="titulo-previa">2. Confira antes de confirmar</h2>
        <div class="kpi-grid importacao-resumo">
            <article class="kpi-card"><p class="kpi-label">Registros válidos</p><p class="kpi-numero"><?= (int) ($previa['total'] ?? 0) ?></p></article>
            <article class="kpi-card"><p class="kpi-label">Novos</p><p class="kpi-numero"><?= (int) ($previa['novos'] ?? 0) ?></p></article>
            <article class="kpi-card"><p class="kpi-label">Já existentes e idênticos</p><p class="kpi-numero"><?= (int) ($previa['identicos'] ?? 0) ?></p></article>
        </div>
        <p class="muted">Primeiras <?= count($previa['amostra'] ?? []) ?> linhas válidas. A importação será revalidada ao confirmar.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Linha</th><th>Indicador</th><th>Competência</th><th>Meta</th><th>Realizado</th><th>Situação</th></tr></thead>
                <tbody>
                <?php foreach (($previa['amostra'] ?? []) as $linha): ?>
                    <tr>
                        <td><?= (int) ($linha['linha'] ?? 0) ?></td>
                        <td><?= escapar((string) ($linha['indicador'] ?? '')) ?></td>
                        <td><?= escapar((string) ($linha['competencia'] ?? '')) ?></td>
                        <td><?= escapar((string) ($linha['meta'] ?? '')) ?></td>
                        <td><?= escapar((string) ($linha['realizado'] ?? '')) ?></td>
                        <td><?= escapar((string) ($linha['situacao'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form action="/?acao=confirmar-importacao" method="post" class="acoes confirmar-importacao formulario-acoes">
            <input type="hidden" name="csrf_token" value="<?= escapar((string) $_SESSION['csrf_importacao']) ?>">
            <button class="botao" type="submit">Confirmar importação</button>
            <span class="muted">Em caso de erro ou conflito, a transação é revertida.</span>
        </form>
    </section>
    <?php endif; ?>

</main>
</body>
</html>
