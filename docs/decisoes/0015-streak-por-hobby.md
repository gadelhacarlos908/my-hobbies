# 0015. Calcular o streak por hobby, válido até o fim do dia seguinte

- Status: Aceita
- Data: 2026-12-05

## Contexto
O plano pede o cálculo de "streak": a sequência de dias consecutivos com prática. Era preciso decidir se ela é contada por hobby ou para o MySkills inteiro, e o que acontece quando ainda não houve sessão no dia de hoje.

## Decisão
- O streak é **por hobby**, considerando todo o histórico até hoje; não há um streak geral.
- A sequência atual é a que termina **hoje ou ontem**. Quem praticou ontem e ainda não hoje mantém a sequência até o fim do dia, com o aviso "pratique hoje para manter".
- O recorde é a maior sequência do histórico, com as datas de início e fim.
- O cálculo usa a técnica de "ilhas": numerando os dias praticados com `ROW_NUMBER()`, a expressão `data - número` é igual para dias consecutivos, e agrupar por ela dá cada sequência. A maior pausa entre sessões usa `LAG()`.

## Alternativas consideradas
- **Streak geral do MySkills:** misturaria hobbies diferentes num número só.
- **Zerar a sequência quando ainda não houve sessão hoje:** desanima quem pratica sempre à noite.
- **Guardar o streak numa coluna:** exigiria atualização a cada sessão e poderia ficar errado ao editar datas antigas.

## Consequências
- O streak é sempre coerente com as sessões registradas, porque é calculado na hora.
- A consulta é mais complexa; está comentada em `myskills_stats_sequencias()`, em `src/db/mySkills.php`.
