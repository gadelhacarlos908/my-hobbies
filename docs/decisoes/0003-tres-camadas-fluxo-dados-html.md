# 0003. Separar o código em três camadas: fluxo, dados e HTML

- Status: Aceita
- Data: 2026-11-07

## Contexto
Nas primeiras versões, cada página PHP misturava SQL, regras e HTML no mesmo arquivo. Com o crescimento (três módulos, login, filtros), os arquivos ficaram difíceis de ler e de alterar sem quebrar outra parte.

## Decisão
O código é organizado em camadas, cada uma num lugar:
- **`public/*.php`: fluxo.** Recebe a requisição, valida a entrada, chama os dados e escolhe a tela. É a única pasta acessível pelo navegador.
- **`src/db/*.php`: dados.** Funções com SQL e nada de HTML (`registros_get`, `registros_cad`...). Toda consulta filtra pelo `usuario_id`.
- **`src/front/**`: HTML.** Templates sem SQL, renderizados por `exibir($telas, $dados)`. Toda saída passa por `h()` (`htmlspecialchars`).
- **`src/funcoes/`:** funções auxiliares sem efeito ao serem incluídas.
- **`src/includes/app.php`:** a inicialização comum (sessão, CSRF, tratamento de erros, fuso).

## Alternativas consideradas
- **Arquivo único por página:** mais simples no começo, mas não escala.
- **MVC completo, com classes e um front controller:** mais próximo de um framework, mas é um salto grande para o estágio do projeto. A ideia fica para a revisão de código e para a fase 4 (API).

## Consequências
- Cada camada pode ser lida e testada separadamente; o SQL fica todo em `src/db/`.
- Os fluxos (`public/`) ainda concentram funções de validação e acabaram crescendo. Isso está anotado para a revisão de código.
- Não há roteador: cada página é um arquivo. A fase 4 vai exigir um para a API.
