# Decisões de arquitetura (ADRs)

Cada arquivo registra uma decisão técnica do projeto: o contexto, o que foi decidido, as alternativas e as consequências. O formato segue o modelo de ADR (Architecture Decision Record) de Michael Nygard.

**Regras:**
- Uma decisão por arquivo, numerada em ordem (`NNNN-titulo-curto.md`).
- Um ADR aceito não é reescrito. Se a decisão mudar, cria-se um ADR novo, e o antigo passa a ter o status "Substituída por NNNN".
- Status possíveis: Proposta, Aceita, Substituída e Descontinuada.

As decisões 0001 a 0018 foram registradas retroativamente em 2026-12-06. A data de cada uma é a de quando foi tomada, pelo histórico do Git.

| # | Decisão | Status | Data |
|---|---|---|---|
| [0001](0001-php-sem-framework.md) | PHP sem framework | Aceita | 2026-08-31 |
| [0002](0002-pg-connect-em-vez-de-pdo.md) | Extensão `pgsql` (`pg_connect`) em vez de PDO | Aceita | 2026-09-07 |
| [0003](0003-tres-camadas-fluxo-dados-html.md) | Três camadas: fluxo, dados e HTML | Aceita | 2026-11-07 |
| [0004](0004-migrations-sql-manuais.md) | Migrations SQL numeradas, sem ferramenta | Aceita | 2026-10-31 |
| [0005](0005-categorias-e-secoes-fixas-do-myfun.md) | Categorias MyFun, MyBody e MySkills; seções fixas no MyFun | Aceita | 2026-11-01 |
| [0006](0006-remover-tags.md) | Remover as tags do escopo | Aceita | 2026-11-01 |
| [0007](0007-metricas-em-jsonb-por-tipo.md) | Métricas do MyBody em JSONB, por tipo de atividade | Aceita | 2026-12-05 |
| [0008](0008-tempo-em-hhmm-guardado-em-minutos.md) | Tempo digitado em HH:MM e guardado em minutos | Aceita | 2026-12-05 |
| [0009](0009-medidas-de-seguranca.md) | CSRF, limite de login e token de senha com hash | Aceita | 2026-11-07 |
| [0010](0010-erros-escondidos-e-registrados.md) | Erros escondidos do usuário e registrados em log | Aceita | 2026-11-07 |
| [0011](0011-filtros-post-sessao-redirect.md) | Filtros por POST, guardados na sessão, com redirect | Aceita | 2026-11-08 |
| [0012](0012-mystats-dentro-de-cada-modulo.md) | MyStats dentro de cada módulo | Aceita | 2026-12-05 |
| [0013](0013-fuso-horario-no-php.md) | Fuso horário definido no PHP | Aceita | 2026-12-05 |
| [0014](0014-metas-so-no-myskills.md) | Metas só no MySkills; semana de segunda a domingo | Aceita | 2026-12-05 |
| [0015](0015-streak-por-hobby.md) | Streak por hobby, válido até o fim do dia seguinte | Aceita | 2026-12-05 |
| [0016](0016-paginacao-limit-offset.md) | Paginação com LIMIT/OFFSET e `COUNT(*) OVER()` | Aceita | 2026-12-05 |
| [0017](0017-apache-em-vez-de-nginx.md) | Apache em vez de Nginx com PHP-FPM | Aceita | 2026-08-31 |
| [0018](0018-email-com-msmtp.md) | E-mail com `mail()` e msmtp | Aceita | 2026-11-07 |

## Modelo para um ADR novo

```markdown
# NNNN. Título no imperativo

- Status: Proposta | Aceita | Substituída por NNNN
- Data: AAAA-MM-DD

## Contexto
O problema ou a dúvida que levou à decisão.

## Decisão
O que foi decidido, em frases afirmativas.

## Alternativas consideradas
- Opção: prós e contras.

## Consequências
O que melhora, o que piora e o que passa a ser obrigatório.
```
