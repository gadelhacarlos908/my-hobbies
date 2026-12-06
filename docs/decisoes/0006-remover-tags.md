# 0006. Remover as tags do escopo

- Status: Aceita
- Data: 2026-11-01

## Contexto
O plano lista "tags e categorias customizáveis" como funcionalidade transversal, e a modelagem inicial criou as tabelas `tags` e `hobby_tags`. Ao definir o escopo do sistema, as tags foram consideradas dispensáveis nesta etapa: a organização já é feita pelas categorias (MyFun, MyBody, MySkills), pelos hobbies e pelos filtros.

## Decisão
As tags saem do escopo. A migration `0005_remover_tags.sql` apaga as tabelas `hobby_tags` e `tags`.

## Alternativas consideradas
- **Manter as tabelas sem tela:** deixaria no banco uma estrutura sem uso.
- **Implementar as tags agora:** mais trabalho, sem benefício claro nesta etapa.

## Consequências
- O modelo fica menor e mais fácil de entender.
- Se a necessidade surgir, as tags voltam com uma migration nova e um ADR que substitua este.
