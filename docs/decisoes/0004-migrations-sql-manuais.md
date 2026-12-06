# 0004. Versionar o banco com migrations SQL numeradas, sem ferramenta

- Status: Aceita
- Data: 2026-10-31

## Contexto
O banco precisa evoluir junto com o código (tabelas novas, colunas, restrições), e qualquer pessoa que clonar o projeto deve chegar ao mesmo esquema. O plano pede migrations manuais, para entender o mecanismo antes de usar uma ferramenta.

## Decisão
- Cada alteração do banco é um arquivo em `sql/migrations/`, numerado em ordem (`0001_criar_usuarios_e_hobbies.sql`, `0002_...`).
- O script `sql/migrar.sh` aplica, em ordem, só as migrations que ainda não foram aplicadas, e registra cada uma na tabela `schema_migrations`.
- Cada migration roda dentro de uma transação junto com o seu registro: ou entra inteira, ou não entra.
- Uma migration aplicada nunca é editada; uma correção vira uma migration nova.
- Dados de exemplo não são migrations; ficam separados, em `sql/seeds/`.

## Alternativas consideradas
- **Ferramentas de migration (Phinx, Flyway, Doctrine Migrations):** mais recursos (como desfazer uma migration), mas escondem o mecanismo e adicionam dependências.
- **Um único `schema.sql` recriado a cada mudança:** simples, mas apaga os dados e não registra a evolução.

## Consequências
- O histórico do esquema fica legível em SQL puro e versionado no Git.
- Não há "desfazer" automático; voltar atrás exige escrever uma migration nova.
- O modelo de dados documentado fora das migrations (o PDF da modelagem) tende a ficar desatualizado.