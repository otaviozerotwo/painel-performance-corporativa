<?php
/** @var list<string> $erros */
/** @var array<string, string> $valores */
/** @var array<int, array<string, mixed>> $indicadores */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar resultado mensal | Painel de Performance</title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<main class="form-page">
    <a href="/" class="voltar">← Voltar ao painel</a>
    <header class="intro-pagina">
        <p class="eyebrow">Dados mensais</p>
        <h1>Registrar meta e resultado mensal</h1>
        <p>Selecione o indicador, escolha o mês de referência e informe meta e realizado.</p>
    </header>

    <?php if ($erros !== []): ?>
        <div class="aviso erro" role="alert">
            <strong>Revise os campos:</strong>
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= escapar($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($indicadores === []): ?>
        <div class="aviso erro" role="alert">
            Não há indicadores cadastrados.
            <a href="/?acao=novo">Cadastre um indicador</a> primeiro.
        </div>
    <?php else: ?>
        <form action="/?acao=salvar-resultado" method="post" class="formulario" accept-charset="UTF-8">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapar((string) $_SESSION['csrf_resultado']) ?>"
            >

            <div class="campo-formulario">
                <label for="indicador_id">Indicador *</label>
                <select id="indicador_id" name="indicador_id" required>
                    <option value="">Selecione um indicador</option>
                    <?php foreach ($indicadores as $indicador): ?>
                        <option
                            value="<?= (int) $indicador['id'] ?>"
                            <?= (string) $indicador['id'] === $valores['indicador_id'] ? 'selected' : '' ?>
                        ><?= escapar((string) $indicador['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo-formulario">
                <label for="competencia">Mês de referência *</label>
                <input
                    type="month"
                    id="competencia"
                    name="competencia"
                    value="<?= escapar($valores['competencia']) ?>"
                    required
                >
                <p class="ajuda">Ex.: novembro/2026. O banco registra a competência como 2026-11-01.</p>
            </div>

            <div class="campo-formulario">
                <label for="meta">Meta *</label>
                <input
                    type="text"
                    inputmode="decimal"
                    id="meta"
                    name="meta"
                    maxlength="13"
                    placeholder="Ex.: 550 ou 550,50"
                    value="<?= escapar($valores['meta']) ?>"
                    required
                >
            </div>

            <div class="campo-formulario">
                <label for="realizado">Realizado *</label>
                <input
                    type="text"
                    inputmode="decimal"
                    id="realizado"
                    name="realizado"
                    maxlength="13"
                    placeholder="Ex.: 525 ou 525,50"
                    value="<?= escapar($valores['realizado']) ?>"
                    required
                >
                <p class="ajuda">Aceita ponto ou vírgula decimal (sem separadores de milhar). Os valores não podem ser negativos.</p>
            </div>

            <div class="acoes formulario-acoes">
                <button type="submit" class="botao">Salvar resultado</button>
                <a href="/" class="cancelar">Cancelar</a>
            </div>
        </form>
    <?php endif; ?>
    
</main>
</body>
</html>
