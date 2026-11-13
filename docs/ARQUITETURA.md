# Arquitetura e decisões

## Mapa geral

```text
Navegador
   │ requisições GET/POST
   ▼
PHP 8.2 — public/index.php
   ├── Controllers ── Models ── PDO ── MySQL 8.4
   └── ImportacaoController
             │ HTTP interno Docker (não exposto)
             ▼
       API Python 3.12
             │ validação / transação SQL
             ▼
          MySQL 8.4

Dashboard: PHP prepara os dados → JSON seguro na página → JavaScript cria SVG.
```

## MVC

- **Model:** `Indicador.php`, `Resultado.php` e `Dashboard.php` encapsulam consultas ao MySQL e inserções utilizando PDO.
- **View:** renderiza HTML, formulários, cartões, tabelas e os dados JSON consumidos pelo JavaScript.
- **Controller:** valida entradas, decide qual operação executar e prepara os dados da View.
- **Roteador:** `public/index.php` aceita apenas ações e métodos HTTP conhecidos.

## Integração CSV

1. O usuário envia um CSV de um sistema *fictício* pela interface PHP.
2. O PHP encaminha os bytes ao serviço Python pela rede interna.
3. O Python confere campos, codificação, competência, decimais, indicadores existentes e registros anteriores.
4. A **prévia não grava**: retorna novos, idênticos e conflitos.
5. Após confirmação do usuário, o Python grava novos registros em transação.
6. Erros e conflitos impedem importações parciais; registros idênticos não são duplicados.
7. O dashboard lê os mesmos registros pela conexão PDO.

## Decisões técnicas

- A tabela `resultados` tem restrição de unicidade por `(indicador_id, competencia)`.
- Usamos `DECIMAL` no MySQL e `Decimal` no Python para evitar erros de arredondamento de valores monetários/quantitativos com casas decimais.
- O PHP define UTF-8 no HTTP; formulários e conexão PDO utilizam UTF-8/`utf8mb4`.
- O gráfico usa SVG gerado com `createElementNS()` e `textContent`, sem injetar conteúdo de usuário como HTML.
- KPIs de diferentes indicadores não têm seus valores somados para evitar misturar unidades.
- A porta web é publicada somente no loopback do host; a API Python não publica porta.
- `docker compose down -v` remove o volume de dados; atualizações comuns não exigem essa operação.

## Limites de escopo

Sem autenticação, autorização, trilha de auditoria, observabilidade de produção, filas e HTTPS. O projeto não é apropriado para produção ou dados sensíveis. A regra de sucesso `realizado >= meta` pressupõe indicador do tipo “quanto maior, melhor”; isso precisaria ser configurável num sistema real.
