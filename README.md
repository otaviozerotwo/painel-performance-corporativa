# Painel de Performance Corporativa

Aplicação **educacional de portfólio** para cadastrar indicadores, acompanhar metas e resultados mensais e **importar dados CSV de sistemas externos fictícios**. Desenvolvida com PHP 8.2, MVC, MySQL, JavaScript e Python.

> **Escopo:** funciona em ambiente Docker local, com dados fictícios. Não há autenticação, autorização nem publicação de uma instância de produção. Não use dados reais de clientes ou cooperados.

## Por que este projeto existe?

Em equipes corporativas, dados de operações podem vir de sistemas diferentes. O painel simula um fluxo simples: receber resultados mensais, validar os dados, compará-los às metas e disponibilizar um acompanhamento visual. O objetivo é exercitar **integração de sistemas, SQL, organização de dados e desenvolvimento web**.

## Funcionalidades

- **Indicadores:** cadastro de nome e descrição.
- **Metas e resultados:** registro mensal por indicador, com restrição de duplicidade por competência.
- **Dashboard:** filtros por indicador e intervalo de meses, cartões KPI, tabela e gráfico **Meta x Realizado** com JavaScript/SVG.
- **Importação de CSV pela interface:** upload → prévia/validação em Python → confirmação → gravação transacional no MySQL.
- **Qualidade de dados:** validação de UTF-8, formato de competência e números; detecção de registros idênticos e conflitos.
- **Tratamento de conflitos:** registros idênticos não são duplicados; divergências são sinalizadas em vez de sobrescritas automaticamente.

**Regra de negócio:** indicadores diferentes podem usar unidades diferentes; por isso, a visão geral não soma valores de metas de indicadores distintos. A classificação `realizado ≥ meta` pressupõe uma métrica em que **quanto maior, melhor**.

## Tecnologias

| Camada | Tecnologias | Uso |
| --- | --- | --- |
| Backend | PHP 8.2, MVC, PDO | Rotas, controllers, formulários e consultas parametrizadas |
| Banco de dados | MySQL 8.4 | Tabelas `indicadores` e `resultados`, chave estrangeira e unicidade |
| Frontend | HTML, CSS, JavaScript, SVG | Formulários, filtros e gráfico sem dependências de CDN |
| Integração | Python 3.12, PyMySQL | Validação de CSV, prévia, detecção de conflitos e transações |
| Ambiente | Docker Compose | Serviços `app`, `db` e `importer` isolados |

## Como executar

**Pré-requisito:** Docker com Docker Compose.

```bash
git clone https://github.com/otaviozerotwo/painel-performance-corporativa.git
cd painel-performance-corporativa
cp .env.example .env
# Defina as senhas locais no arquivo .env
docker compose up -d --build
docker compose ps
```

Páginas locais:
- Dashboard: http://localhost:8080/
- Novo indicador: http://localhost:8080/?acao=novo
- Registrar resultado: http://localhost:8080/?acao=novo-resultado
- Importar CSV: http://localhost:8080/?acao=importar

A porta HTTP da aplicação fica vinculada ao `127.0.0.1` no computador; a API Python é acessível apenas pela rede interna do Docker.

## Como experimentar a importação

1. Cadastre os indicadores esperados pelo CSV, caso ainda não existam.
2. Acesse **Importar CSV** e envie `importer/dados_exemplo.csv` (dados fictícios).
3. Confira a prévia: novos registros, idênticos, erros e conflitos.
4. Confirme a gravação no MySQL.
5. Volte ao dashboard e confira os meses importados.
6. Importe novamente o mesmo CSV e observe que registros idênticos não são duplicados.

A importação representa um **processamento recorrente** de dados exportados por outro sistema fictício, não somente uma carga inicial de instalação.

## Capturas da aplicação

- `docs/screenshots/dashboard.png`
- `docs/screenshots/importar_csv.png`
- `docs/screenshots/registrar_indicador.png`
- `docs/screenshots/registrar_resultado.png`

## Testes

```bash
docker compose exec app php tests/test_dashboard.php
docker compose exec importer python -m unittest discover -s tests -v
```

## Estrutura

```text
app/
  Config/                conexão PDO
  Controllers/           validação e fluxo MVC
  Models/                consultas e gravações
  Views/                 páginas PHP e HTML
public/                  entrada web, CSS e JavaScript
python/                  API de importação CSV, validações e testes
database/                tabelas e dados fictícios iniciais
tests/                   testes PHP
docs/                    arquitetura, demonstração, capturas e publicação
```

## Documentação

- [Arquitetura e decisões](docs/ARQUITETURA.md)

## Limitações e melhorias futuras

Este é um projeto **local de estudo**, não um produto para produção. Ainda não há autenticação, controle de permissões, HTTPS, logs operacionais de produção nem suporte a indicadores nos quais valores menores são melhores. Futuras melhorias possíveis incluem autenticação, histórico de importações e perfis de acesso.