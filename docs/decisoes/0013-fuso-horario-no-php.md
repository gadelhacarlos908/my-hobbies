# 0013. Definir o fuso horário no PHP e passar o "hoje" para o SQL

- Status: Aceita
- Data: 2026-12-05

## Contexto
Os containers do PHP e do PostgreSQL rodam em UTC. As metas diárias e o streak dependem do "hoje" do usuário: em UTC, o dia virava às 21h no horário de Brasília, e uma sessão registrada à noite contaria para o dia seguinte.

## Decisão
- O fuso vem da variável `APP_TIMEZONE` do `.env` (padrão `America/Sao_Paulo`), lida em `config/app.php` e aplicada com `date_default_timezone_set()` em `src/includes/app.php`.
- Consultas que dependem do dia atual recebem o "hoje" do PHP como parâmetro (`date("Y-m-d")` → `$n::date`), em vez de usar `CURRENT_DATE` do banco.

## Alternativas consideradas
- **Mudar o fuso do PostgreSQL:** afetaria todos os `TIMESTAMPTZ` exibidos e não acompanharia um usuário em outro fuso.
- **Fuso por usuário, guardado na conta:** o mais correto para um sistema com usuários em vários países, mas desnecessário por enquanto.

## Consequências
- O "hoje" é o mesmo no PHP e nas consultas.
- Todo código novo que dependa do dia atual precisa receber a data do PHP.
- Se o sistema passar a ter usuários em vários fusos, o fuso por usuário vira um ADR novo.
