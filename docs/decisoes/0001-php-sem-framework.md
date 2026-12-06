# 0001. Construir o backend em PHP sem framework

- Status: Aceita
- Data: 2026-08-31

## Contexto
O MyHobbies é um projeto de estudo para evoluir de júnior a pleno. O plano de desenvolvimento propõe começar "no braçal", para entender o que os frameworks fazem por baixo (roteamento, sessão, validação, acesso ao banco), e só depois adotar um framework para ganhar produtividade.

## Decisão
O backend é escrito em PHP puro, sem framework e sem dependências do Composer, durante as fases 1 a 5. Cada peça (conexão, CSRF, sessão, filtros, paginação, envio de e-mail) é implementada no próprio projeto.

## Alternativas consideradas
- **Laravel desde o início:** muito mais produtivo, mas esconde justamente os mecanismos que o projeto quer ensinar.
- **Micro-framework (Slim, por exemplo):** meio-termo, mas ainda delega o roteamento e o ciclo da requisição.

## Consequências
- Cada mecanismo de segurança e infraestrutura precisa ser escrito e testado à mão, o que dá mais trabalho e exige mais cuidado.
- O código mostra explicitamente o que acontece em cada requisição, o que é bom para aprender e para revisar.
- Os padrões do projeto ficam documentados nos ADRs e nas convenções de código, já que não há um framework impondo-os.
- Depois da fase 5, o plano sugere refazer o backend em Laravel para comparar as duas abordagens.
