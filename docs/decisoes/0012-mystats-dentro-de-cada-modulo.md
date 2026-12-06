# 0012. Colocar o MyStats dentro de cada módulo

- Status: Aceita (substitui a ideia de 2026-11-14 de um MyStats no hub)
- Data: 2026-12-05

## Contexto
O plano pede estatísticas para cada categoria. A primeira ideia, de 2026-11-14, era uma área MyStats secundária no hub, com as estatísticas de todas as categorias. Na prática, cada categoria tem estatísticas muito diferentes (notas e horas no MyFun, carga e distância no MyBody, streak e metas no MySkills), e uma página única ficaria longa e difícil de ler.

## Decisão
- O hub (`myHub.php`) mostra só os três módulos: MyFun, MyBody e MySkills.
- Cada módulo tem o próprio MyStats, aberto com `?tela=stats` na página do módulo e acessado por um link na tela inicial dele.
- No código: a função `mystats()` fica no fluxo do módulo, as consultas usam o prefixo `<modulo>_stats_` em `src/db/`, e o template é `src/front/<modulo>/stats.php`. O que é comum (período, barras) fica em `src/funcoes/stats.php`.

## Alternativas consideradas
- **MyStats como quarto item do hub:** foi a primeira ideia; substituída por misturar assuntos diferentes numa tela só.
- **Dashboard geral:** é a visão unificada que o plano prevê para a fase 4, com a API e os gráficos.

## Consequências
- Cada MyStats é focado e evolui de forma independente.
- Não há, por enquanto, uma visão consolidada de todos os hobbies; ela fica para o dashboard da fase 4.
