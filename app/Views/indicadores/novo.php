<?php
/** @var list<string> $erros */
/** @var array<string, string> $valores */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Novo indicador | Painel de Performance</title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<main class="form-page">
    <a href="/" class="voltar">← Voltar ao painel</a>
    <h1>Cadastrar indicador</h1>
    <p>Defina o que você quer medir. Metas e resultados mensais são cadastrados separadamente no painel.</p>

    <?php if ($erros !== []): ?>
        <div class="aviso erro" role="alert">
            <strong>Verifique os campos:</strong>
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= escapar($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="/?acao=salvar" method="post" class="formulario" accept-charset="UTF-8">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar((string) $_SESSION['csrf_token']) ?>"
        >

        <label for="nome">Nome do indicador <span aria-hidden="true">*</span></label>
        <input
            id="nome"
            name="nome"
            type="text"
            maxlength="120"
            value="<?= escapar($valores['nome']) ?>"
            placeholder="Ex.: Atendimentos finalizados"
            autocomplete="off"
            required
        >

        <label for="descricao">Descrição (opcional)</label>
        <textarea
            id="descricao"
            name="descricao"
            rows="4"
            maxlength="255"
            placeholder="Ex.: Quantidade mensal de atendimentos concluídos"
        ><?= escapar($valores['descricao']) ?></textarea>

        <div class="acoes">
            <button type="submit" class="botao">Salvar indicador</button>
            <a href="/" class="cancelar">Cancelar</a>
        </div>
    </form>
</main>
</body>
</html>
