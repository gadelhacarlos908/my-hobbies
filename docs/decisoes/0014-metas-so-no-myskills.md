# 0014. Ter metas só no MySkills, com a semana de segunda a domingo

- Status: Aceita
- Data: 2026-12-05

## Contexto
O plano prevê metas no estudo e prática ("praticar violão 30min por dia", "completar o curso X"). A tabela `metas`, criada na migration 0001, aceita qualquer hobby. Era preciso decidir onde as metas aparecem, quais tipos existem e o que conta como "semana".

## Decisão
- As metas existem, por enquanto, só no MySkills, num bloco na página de cada hobby.
- Há três tipos, identificados pela coluna `unidade`:
  - **tempo** (`minutos`): o alvo é digitado em HH:MM, até 999:59, e o progresso soma a duração das sessões;
  - **sessões** (`sessoes`): o alvo vai de 1 a 999, e o progresso conta as sessões;
  - **concluir** (`itens`): é marcada à mão (`concluida_em`), com prazo opcional.
- Períodos: o dia de hoje, a semana **de segunda a domingo** (`date_trunc('week')`, padrão ISO), o mês do calendário, ou uma vez só (da data de início até a data limite).
- O progresso é calculado na consulta, a partir de `sessoes_pratica`, e não é guardado.

## Alternativas consideradas
- **Metas em todos os módulos:** possível com a mesma tabela, mas cada módulo mede progresso de um jeito diferente. Fica para depois, se houver uso.
- **Semana de domingo a sábado:** é o padrão de alguns calendários, mas o ISO e o `date_trunc` do PostgreSQL usam a segunda-feira.
- **Guardar o progresso numa coluna:** a leitura ficaria mais rápida, mas o valor teria de ser atualizado a cada sessão e poderia ficar inconsistente.

## Consequências
- Não há dado duplicado: editar ou excluir uma sessão muda o progresso na hora.
- Levar metas para o MyFun ou o MyBody exige definir como o progresso é medido em cada um.
