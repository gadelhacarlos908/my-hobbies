# 0011. Enviar filtros por POST, guardá-los na sessão e redirecionar

- Status: Aceita
- Data: 2026-11-08

## Contexto
As listas das três categorias ganharam filtros e ordenação por coluna. Era preciso decidir onde o filtro vive: no endereço (GET), no formulário ou na sessão. O filtro também deveria continuar valendo depois de editar ou excluir um registro.

## Decisão
- O formulário de filtro envia por POST um campo `pagina` (o módulo, como `my_fun`) e os campos em `filtro[...]`, incluindo `filtro[ordem]` e `filtro[dir]`.
- `filtros_processar()` guarda o filtro na sessão, numa chave por lista (`$_SESSION["filtros"]["menu:lista"]`), e redireciona para a própria página (padrão POST, sessão, redirecionamento).
- O SQL de cada campo fica na função de listagem em `src/db/`, que só reconhece os campos que conhece e usa parâmetros; nada do POST vira SQL.
- Os cabeçalhos das colunas são botões do mesmo formulário, e clicar de novo inverte a direção.

## Alternativas consideradas
- **Filtros no endereço (GET):** dá para salvar e compartilhar o link, mas o endereço fica longo, e cada link de editar ou excluir teria de repetir o filtro.
- **Filtro só no formulário, sem guardar:** ele se perderia a cada ação.

## Consequências
- O filtro sobrevive a editar e excluir, e o botão "voltar" do navegador não reenvia formulários.
- Uma lista filtrada não pode ser compartilhada por link.
- Sair da conta limpa os filtros, porque eles ficam na sessão.
