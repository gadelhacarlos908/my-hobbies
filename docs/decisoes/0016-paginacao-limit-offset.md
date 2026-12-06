# 0016. Paginar no servidor com LIMIT/OFFSET e COUNT(*) OVER()

- Status: Aceita
- Data: 2026-12-05

## Contexto
As listas traziam todos os registros de uma vez. Com o uso contínuo (anos de treinos e sessões), as páginas ficariam lentas e longas. O plano pede paginação no servidor.

## Decisão
- As três listas principais (itens de cada seção do MyFun, treinos do MyBody e sessões do MySkills) mostram **20 registros por página** (`POR_PAGINA`). Listas pequenas (hobbies, metas, sessões de um item do MyFun) não são paginadas.
- A consulta usa `LIMIT` e `OFFSET` como parâmetros, e `COUNT(*) OVER()` traz o total do filtro na mesma consulta.
- A ordenação sempre termina numa coluna única (`id`), para a ordem ser estável entre as páginas.
- A página vai no endereço (`&p=2`). Editar e excluir mantêm a página atual; filtrar, ordenar e cadastrar voltam para a primeira. Uma página que não existe mais leva à última que existe.
- A navegação mostra os números das páginas (com "…" nos saltos) e os links de anterior e próxima.

## Alternativas consideradas
- **Paginação por chave (keyset, `WHERE (data, id) < (...)`):** mais rápida em tabelas enormes, mas não permite pular direto para a página 7 e é mais complexa. O volume do projeto não justifica.
- **Uma consulta separada para o total:** funciona, mas faz duas consultas por página.
- **Tamanho de página escolhido pelo usuário:** pode vir depois.

## Consequências
- As páginas carregam rápido, qualquer que seja o tamanho do histórico.
- O `OFFSET` fica mais lento quanto mais distante a página, o que não é um problema na escala de um sistema pessoal.
