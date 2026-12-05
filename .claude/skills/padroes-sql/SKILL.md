---
name: padroes-sql
description: Padrões de banco de dados do my-hobbies (PostgreSQL 16). Use ao criar ou alterar tabelas, migrations, índices ou queries SQL.
---

# Padrões SQL do my-hobbies

## Organização

- Todo arquivo SQL fica em `sql/`, na raiz do projeto. Nunca em `public/`, a única pasta acessível pelo navegador.
- Migrations ficam em `sql/migrations/`, numeradas com quatro dígitos: `0001_descricao.sql`.
- Uma migration já aplicada não é editada. Mudanças entram em um novo arquivo, para que o histórico do schema seja reproduzível.
- Migrations são aplicadas com `docker compose exec postgres sh /sql/migrar.sh`. O script registra cada uma em `schema_migrations` e executa apenas as pendentes.
- Os arquivos de migration não têm `BEGIN`/`COMMIT`, porque o script já roda cada um em uma transação.

## Nomes

- Tabelas e colunas em português e em `snake_case`.
- Tabelas no plural: `hobbies`, `itens_consumo`.

## Tipos

| Dado | Tipo | Motivo |
| --- | --- | --- |
| Chave primária | `BIGINT GENERATED ALWAYS AS IDENTITY` | É o padrão SQL atual e impede inserir ids manualmente por engano. |
| Data e hora | `TIMESTAMPTZ` | Guarda o instante exato, sem ambiguidade de fuso. |
| Dia | `DATE` | Serve para datas sem hora, como o dia de um treino. |
| Lista fixa de valores | `TEXT` + `CHECK` | Adicionar ou remover um valor exige apenas trocar a constraint. |

## Integridade

- Toda FK tem índice. O PostgreSQL não cria esse índice sozinho, e sem ele os JOINs e as exclusões ficam mais lentos.
- Tabelas específicas de uma categoria usam FK composta (`hobby_id`, `categoria`) para `hobbies (id, categoria)`. A coluna `categoria` tem valor fixo, garantido por `DEFAULT` e `CHECK`.
- O banco é a última barreira. O PHP valida antes, para não gerar erros de banco desnecessários (ver `padroes-php`).
- FKs para `hobbies` usam `ON DELETE RESTRICT`. O fluxo de exclusão confirmada fica em `padroes-php`.
- FKs para `itens_consumo` usam `ON DELETE CASCADE`. Antes de apagar, o PHP avisa quantos registros existem e pede confirmação.
- Valores calculáveis, como streak e nota atual, não viram coluna. São obtidos por query a partir do histórico.

## Consultas de estatística

- Sequência de dias seguidos (streak): técnica "ilhas". Com os dias distintos praticados, `data - ROW_NUMBER() OVER (PARTITION BY hobby_id ORDER BY data)::int` dá o mesmo valor para dias consecutivos; agrupar por esse valor dá cada sequência, com `COUNT(*)`, `MIN(data)` e `MAX(data)`. Exemplo: `myskills_stats_sequencias` em `src/db/mySkills.php`.
- Intervalo entre registros: `LAG(data) OVER (PARTITION BY ... ORDER BY data)` traz a data anterior. Para ficar com uma linha por grupo (a maior pausa de cada hobby), use `DISTINCT ON (grupo) ... ORDER BY grupo, critério DESC`.
- O mais frequente: `mode() WITHIN GROUP (ORDER BY expressão)`. No empate, vence o primeiro na ordem.
- Valor de uma linha escolhida dentro do grupo: `(array_agg(coluna ORDER BY critério))[1]`.
- Série com meses zerados: `generate_series(inicio, fim - interval '1 month', interval '1 month')` com `LEFT JOIN`. Se o lado direito tiver mais de uma tabela, junte-as entre parênteses (`LEFT JOIN (a JOIN b ON ...) ON ...`) para não perder os meses vazios.
- Datas que dependem do "hoje" do usuário recebem o dia como parâmetro (`$2::date`) vindo do PHP, porque o banco roda em UTC.

## Paginação

- Listas paginadas usam `LIMIT $n OFFSET $m` como parâmetros (`sql_pagina()` em `src/funcoes/paginacao.php`), sempre no fim da consulta, depois do `ORDER BY`.
- O total de registros do filtro vem na mesma consulta, com `COUNT(*) OVER() AS total_linhas`: a window function é calculada antes do `LIMIT`, então cada linha da página traz o total geral.
- A ordem precisa ser estável, terminando numa coluna única (`..., id`); sem isso, um registro pode aparecer em duas páginas ou em nenhuma.
- `OFFSET` fica lento em tabelas muito grandes (o banco lê e descarta as linhas puladas). Para o volume do my-hobbies é suficiente; a alternativa seria paginação por chave (`WHERE (data, id) < ($ultima_data, $ultimo_id)`).
