# 0002. Acessar o banco com a extensão pgsql (pg_connect) em vez de PDO

- Status: Aceita
- Data: 2026-09-07

## Contexto
O projeto começou com PDO (`pdo_pgsql`), como sugere o plano de desenvolvimento. O ambiente profissional em que o projeto se apoia usa PHP e PostgreSQL com a extensão nativa `pgsql` (`pg_connect`, `pg_query_params`), e um dos objetivos do projeto é a especialização nesse mesmo padrão de código.

## Decisão
O acesso ao banco usa a extensão `pgsql`:
- a conexão é aberta com `pg_connect`;
- as consultas são executadas com `pg_query_params`, sempre com parâmetros `$1, $2...`, nunca com valores concatenados no SQL;
- as funções `selectDB()` e `executarDB()` (em `src/funcoes/funcoes_banco_dados.php`) centralizam a execução e o tratamento de erro.

## Alternativas consideradas
- **PDO:** é a interface padrão do PHP, funciona com vários bancos e é o que o plano propunha. Foi trocado por não ser o padrão do ambiente profissional de referência.

## Consequências
- O projeto pratica o mesmo estilo de código do dia a dia profissional.
- A proteção contra SQL injection continua garantida, porque `pg_query_params` envia os valores separados da consulta.
- O código fica preso ao PostgreSQL. Trocar de banco exigiria reescrever a camada de acesso, o que não é um objetivo do projeto.
- `pg_query_params` devolve tudo como texto (booleanos como `"t"`/`"f"`, números como string), então o PHP converte os tipos onde precisa.
