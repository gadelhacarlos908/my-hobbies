# 0005. Nomear as categorias MyFun, MyBody e MySkills, com seções fixas no MyFun

- Status: Aceita
- Data: 2026-11-01

## Contexto
O plano define três categorias de hobby: consumo, atividade física e estudo e prática. Era preciso dar a elas nomes de produto e decidir como o consumo é organizado, já que livros, filmes e jogos são todos "consumo", mas com tipos diferentes.

## Decisão
- O sistema se chama **MyHobbies**, e as categorias se chamam **MyFun** (consumo), **MyBody** (atividade física) e **MySkills** (estudo e prática). No banco, `hobbies.categoria` mantém os valores `consumo`, `atividade_fisica` e `estudo_pratica`.
- No MyBody e no MySkills, o usuário cria os próprios hobbies (por exemplo "Corrida" ou "Violão").
- No MyFun, as seções são **fixas**: Games, Filmes, Livros, Mangás/HQs, Séries (com séries e animes) e Músicas. Cada seção é um hobby criado automaticamente no primeiro cadastro, e cada uma aceita só os tipos dela.

## Alternativas consideradas
- **Hobbies livres também no MyFun:** mais flexível, mas o usuário teria de criar "Livros" antes de cadastrar um livro, e as estatísticas por tipo ficariam inconsistentes.
- **Tabela de categorias configurável:** flexível demais para o objetivo do projeto.

## Consequências
- A interface do MyFun abre direto nas seções, sem a etapa de criar hobbies.
- Adicionar uma seção exige mudar o código (`SECOES` em `src/funcoes/myfun_dados.php`) e a restrição de tipos no banco (migration, como a 0006).
- Os nomes no banco e na interface são diferentes, o que precisa estar claro para quem lê o código.
