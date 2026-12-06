# 0010. Esconder os erros do usuário e registrá-los em log

- Status: Aceita
- Data: 2026-11-07

## Contexto
Mensagens de erro do PHP ou do banco exibidas na tela revelam detalhes internos (consultas, caminhos de arquivos, nomes de tabelas) que ajudam um atacante e confundem o usuário.

## Decisão
- O PHP roda com `display_errors = Off` e grava os erros em `tmp/erroDB` (configurado no `Dockerfile`), fora da pasta pública.
- `src/includes/app.php` registra um tratador de exceções e uma função de encerramento: qualquer exceção ou erro fatal é registrado no log, e o usuário vê só uma mensagem genérica (`erro_generico()`).
- O conteúdo de `tmp/` não vai para o Git, porque pode conter dados.

## Alternativas consideradas
- **Mostrar os erros durante o desenvolvimento:** mais prático para depurar, mas fácil de esquecer ligado e cria diferença entre os ambientes.
- **Serviço externo de monitoramento de erros:** útil em produção; fica para a fase 5 ("logs centralizados").

## Consequências
- Para depurar, é preciso ler `tmp/erroDB`.
- Avisos (como "deprecated" no PHP 8.5) também vão para o log; conferir que ele está vazio depois dos testes revelou problemas reais.
- O log cresce sem limite. A rotação fica para a fase 5.
