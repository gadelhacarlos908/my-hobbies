# 0007. Guardar as métricas do MyBody em JSONB, conforme o tipo de atividade

- Status: Aceita
- Data: 2026-12-05

## Contexto
Cada atividade física mede coisas diferentes: a musculação tem exercícios com séries, repetições e carga; a corrida tem distância; a luta tem o tipo de treino. Uma tabela com uma coluna para cada métrica teria a maioria das colunas vazias, e cada atividade nova exigiria uma migration. O plano propõe o JSONB justamente para praticar dados semiestruturados.

## Decisão
- Cada hobby do MyBody tem um **tipo de atividade** (`hobbies.tipo_atividade`: musculação, corrida, caminhada, ciclismo, natação, luta ou outro), criado na migration 0009.
- Os treinos guardam as métricas na coluna `registros_atividade.metricas` (JSONB), com uma estrutura por tipo. Por exemplo, na musculação: `{"exercicios": [{"nome", "series", "repeticoes", "carga_kg", "tempo_min"}]}`. Todos os tipos aceitam também a chave `texto`, livre.
- O PHP valida e monta o JSON (`src/funcoes/mybody_dados.php`); o banco só exige que seja um objeto.
- As consultas usam os operadores do PostgreSQL: `->`, `->>`, `?` e `jsonb_array_elements`.

## Alternativas consideradas
- **Colunas fixas para todas as métricas:** tipos e validação no banco, mas muitas colunas vazias e uma migration a cada atividade nova.
- **Uma tabela por tipo de atividade:** muito estruturado, porém multiplica tabelas e consultas.
- **Texto livre:** simples, mas impede filtros e estatísticas, como a evolução de carga.

## Consequências
- Um tipo novo de atividade exige só código, sem migration.
- A validação da estrutura fica no PHP, e o banco não garante os campos internos.
- As estatísticas (evolução de carga, distância, ritmo) usam consultas JSONB mais complexas do que com colunas fixas.
