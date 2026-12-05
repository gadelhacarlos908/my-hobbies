---
name: padroes-php
description: Padrões de código PHP do my-hobbies (PHP sem framework com a extensão pgsql). Use ao criar ou alterar código PHP, principalmente acesso ao banco, validações e saída HTML.
---

# Padrões PHP do my-hobbies

## Forma de trabalho

- Pedir permissão antes de alterar arquivos e explicar de forma didática o que será feito.
- Claude não executa operações de Git, como commit, branch ou push. O versionamento é feito pelo dono do projeto.

## Acesso ao banco

- As funções acessam o banco por `src/funcoes/funcoes_banco_dados.php`: `selectDB` para leituras e `executarDB` para escritas. Só esse arquivo chama `pg_query_params`.
- A query fica em uma variável `$query`, com marcadores `$1`, `$2`, e é enviada à função junto com os parâmetros. Listas longas ficam em `$parametros`.
- Nunca concatene valores na query, para evitar SQL Injection. Nomes de tabela só entram por constantes da página.
- Toda query de dados do usuário filtra por `usuario_id`, para que uma pessoa nunca veja dados de outra. O valor vem de `exigir_login()`, nunca do formulário.

## Organização em três camadas

Cada página é dividida em três arquivos com o mesmo nome:

| Camada | Onde | Pode | Não pode |
| --- | --- | --- | --- |
| Fluxo | `public/myBody.php` | Ler `$_GET`/`$_POST`, validar, chamar o CRUD, redirecionar e chamar `exibir()` | SQL e HTML |
| CRUD | `src/db/myBody.php` | SQL por `selectDB`/`executarDB` | `$_GET`, `$_POST`, redirecionamento e HTML |
| Tela | `src/front/myBody/registros.php` | HTML com `<?= h(...) ?>`, laços e condições de exibição | Consultas ao banco e regras de negócio |

- O fluxo termina com `exibir(["pasta/tela"], [...])`. O template só enxerga as variáveis passadas nesse array.
- Acima de cada lista fica a `<div class="barra-acoes">` com dois `<details>` fechados: **Filtrar** (o `<summary>` usa `filtros_rotulo($filtro)`, que mostra a quantidade de filtros ativos, como "Filtrar (2)") e **+ Novo Item**, **+ Novo Registro** etc. Os dois têm `name="barra-acoes"`, o que faz o navegador abrir só um por vez. O formulário aberto aparece abaixo da barra (`public/css/app.css`). O fluxo passa `form_aberto`, verdadeiro ao editar ou quando o cadastro volta com erro.
- `src/funcoes/` guarda só arquivos de funções reutilizadas, que não executam nada ao serem incluídos: banco (`funcoes_banco_dados.php`, `conectar_banco.php`), utilidades (`uteis.php`), e-mail (`email.php`) e fluxo de hobbies (`hobbies_fluxo.php`).
- `src/includes/app.php` é o único arquivo de inicialização: inclui as funções, liga a captura de erros, inicia a sessão e confere o CSRF. Toda página começa por ele.
- Cabeçalho e rodapé ficam em `src/front/layout/`. Scripts entram pela chave `scripts` do array.
- Funções CRUD de registros: `registros_get`, `registros_cad`, `registros_up`, `registros_del`. Funções de validação e leitura do formulário (`registros_validar`, `registros_dados_post`) ficam no fluxo.
- O CRUD de hobbies fica em `src/db/hobbies.php`, e o fluxo compartilhado de hobbies do MyBody e do MySkills, em `src/funcoes/hobbies_fluxo.php`.
- O MyFun não cadastra hobbies: tem categorias fixas (Games, Filmes, Livros, Mangás/HQs, Séries e Músicas), definidas em `SECOES` em `public/myFun.php`. Cada uma vira um hobby da categoria `consumo`, criado no primeiro cadastro de item.
- No MyFun, **Editar** corrige título, tipo e data de início. A **situação** só muda pelo **Atualizar** (`registros_atualizar`), que também pode somar uma linha ao histórico (nota, review, conclusão) na mesma transação. A situação inicial é escolhida no cadastro.
- Sessões de consumo (`sessoes_consumo`) ficam na tela do Atualizar de cada item: data, duração digitada em horas e minutos e gravada em minutos, e observações. A primeira sessão de um item em "Quero" o passa para "Em andamento" e preenche a data de início vazia, na mesma transação. A lista mostra o tempo total (`minutos_hm()` em `uteis.php`).
- No MyFun, review e data de conclusão só valem com situação Concluído ou Abandonado (`SITUACOES_ENCERRADAS`), no cadastro e no Atualizar. O PHP descarta esses campos nas outras situações, e `public/js/situacao.js` mostra ou esconde os elementos marcados com `data-encerrado`. A nota vale em qualquer situação.
- Arquivos que o navegador baixa direto, como JavaScript e futuramente CSS, ficam em `public/`.

## Saída

- Todo dado exibido em HTML passa por `htmlspecialchars`, para evitar XSS.

## Validação

- O PHP valida antes de gravar. Isso inclui conferir se o hobby pertence à categoria do registro.
- As constraints do banco continuam existindo como garantia final (ver `padroes-sql`).
- Campos de tempo (duração dos treinos, das sessões de prática e de consumo, tempo dos exercícios) são digitados em HH:MM, em campo de texto com `pattern="\d{1,2}:[0-5]\d"`, até 99:59 (o alvo das metas de tempo vai até 999:59, com `data-tempo-max="999"`). O PHP converte com `hhmm_para_minutos()` (vazio vira null e inválido vira false), e o banco guarda minutos. Na edição, `minutos_para_hhmm()` preenche o campo. As listas mostram `minutos_hm()` ("1h30") ou "90 min". Não use `type="time"`, que é hora do dia, limitada a 23:59. Todo campo de tempo leva o atributo `data-tempo`, e a página inclui `js/tempo.js`. Ao sair do campo, o script completa o formato ("0130" e "130" viram "01:30"; "1:5" vira "01:05"; 1 ou 2 dígitos são minutos, então "45" vira "00:45" e "90" vira "01:30") e avisa na hora se houver caractere que não seja número ou ":".

## Exclusão de hobbies

1. Um hobby sem registros pode ser excluído direto.
2. Um hobby com registros não é excluído direto. O sistema avisa que há registros e pergunta se a pessoa não prefere alterá-los.
3. Só depois da confirmação os registros e o hobby são apagados, em uma única transação (`BEGIN`/`COMMIT`). Se algo falhar, nada é apagado.

## Estrutura e credenciais

- `public/` é a raiz do Apache e guarda só o fluxo das páginas e arquivos estáticos. Código interno fica em `src/`, e configurações em `config/`.
- Senhas ficam apenas no `.env`, que não é versionado. O código lê os valores com `getenv`, e o `.env.example` mostra o formato.

## Autenticação e sessão

- Toda página interna começa com `$usuario_id = exigir_login();`, logo após incluir `app.php`. Só `index.php`, `redefinir_senha.php` e `sair.php` são públicas.
- Senhas usam `password_hash` e `password_verify`, com no mínimo 8 caracteres (`senha_validar`).
- O login chama `usuario_entrar()`, que regenera o ID da sessão.
- Todo formulário POST inclui `<?= csrf_campo() ?>`. O `app.php` recusa com 400 qualquer POST sem token válido.
- Mensagens de login e de "esqueci a senha" não revelam se um e-mail tem conta.
- Tokens de redefinição: o link leva o token, e o banco guarda só o hash SHA-256, com validade de 1 hora e uso único.
- Links em e-mails usam `APP_URL` do `.env`, nunca o cabeçalho Host da requisição.
- E-mails saem por `email_enviar()` (`mail()` e `msmtp`). O destino SMTP é configurado no `.env`: Mailpit no ambiente local e servidor real em produção.
- Login: 5 senhas erradas para o mesmo e-mail em 15 minutos bloqueiam esse e-mail por 15 minutos (tabela `tentativas_login`). O bloqueio é conferido antes da senha, e um login certo apaga as falhas.

## Erros

- O usuário nunca vê detalhes técnicos: `display_errors` fica desligado, e exceções não tratadas mostram só "Algo deu errado" com status 500 (`erro_generico()` em `src/funcoes/uteis.php`).
- Todos os erros do PHP vão para `tmp/erroDB`, fora da pasta pública e ignorado pelo Git. Para investigar um problema, leia esse arquivo.
- Para registrar algo no log, use `error_log()`. Nunca use `echo` ou `var_dump` com dados de erro.

## Filtros e ordenação de listas

O formato é o mesmo que uma API de consulta receberá no futuro:

```text
POST <lista>
  pagina           = my_fun | my_body | my_skills   (o menu atual)
  filtro[campo]    = valor
  filtro[ordem]    = campo de ordenação
  filtro[dir]      = asc | desc   (opcional)
  acao             = filtro_limpar   (só no botão Limpar)
```

- Nenhuma página declara `const` de filtro. O fluxo só chama `$filtro = filtros_processar("my_fun", $lista, $url)` e repassa o array `$filtro` ao CRUD e à tela.
- `filtros_processar` (em `src/funcoes/filtros.php`) só age quando `$_POST["pagina"]` é o menu da página. Ele limpa a entrada (só textos curtos), guarda em `$_SESSION["filtros"]["menu:lista"]` e redireciona (POST, sessão, redirecionamento). A lista é, por exemplo, `livros`, o `hobby_id` ou `hobbies`.
- **O SQL dos filtros fica só no CRUD.** A função de listagem em `src/db/` reconhece cada campo com um `if` e usa `sql_filtro($where, $parametros, "coluna = {v}", $valor)`, que vira `$3`, `$4`... O nome de campo vindo do POST nunca vira SQL: campos desconhecidos simplesmente não têm `if`.
- Ordenação: um `match` no CRUD traduz `$filtro["ordem"]` para a expressão SQL. O que não está no `match` usa a ordem padrão, porque `ORDER BY` não aceita `$1`. Use `sql_ordem($expressao, $filtro, $padrao)`.
- Em "contém", use `sql_contem($texto)`, que escapa `%` e `_`.
- Na tela, cada lista tem um `<form id="filtros" method="post">` com CSRF, o campo oculto `pagina` e os campos `filtro[...]`. Os títulos de coluna são `<button form="filtros" name="filtro[ordem]" value="campo">`. Sem `filtro[dir]`, clicar de novo na mesma coluna inverte a direção.
- "Limpar" apaga os filtros e mantém a ordem. Filtrar sem `filtro[ordem]` também mantém a ordem atual. Sair da conta apaga tudo.

## MyBody: tipos de atividade e métricas

- Cada hobby do MyBody tem um tipo (`hobbies.tipo_atividade`): musculação, corrida, caminhada, ciclismo, natação, luta ou outro. O banco só aceita tipo em hobbies de atividade física. Os tipos e os rótulos ficam em `src/funcoes/mybody_dados.php`.
- O tipo é obrigatório ao criar ou editar um hobby do MyBody. Ele não pode mudar se o hobby já tiver treinos, com uma exceção: hobbies antigos sem tipo podem recebê-lo, e até lá funcionam como "Outro".
- As métricas de cada treino ficam no JSONB `registros_atividade.metricas`, montado no fluxo por `metricas_dados_post($tipo)` e gravado inteiro (`$5::jsonb`):
  - musculação: `{"exercicios": [{"nome", "series", "repeticoes", "carga_kg", "tempo_min"}]}`, com até 30 exercícios e linhas vazias ignoradas;
  - corrida, caminhada e ciclismo: `{"distancia_km"}`. O ritmo (min/km) e a velocidade (km/h) são calculados com a duração, não gravados;
  - natação: `{"distancia_m"}`;
  - luta: `{"tipo_treino"}`, com os valores físico, condicionamento, técnico ou sparring;
  - todos: `{"texto"}` para anotações livres.
- Campos vazios não entram no JSON. Um treino sem métricas grava `{}`, então use `json_encode($m ?: new stdClass())`, porque um array vazio viraria `[]`.
- A lista mostra `metricas_resumo()`, como "5,2 km · 5:46 min/km". A busca por texto também procura no nome dos exercícios, com `jsonb_array_elements`.
- O botão "+ Exercício" (`public/js/exercicios.js`) copia a última linha com o próximo índice: `exercicios[1][nome]`...

## MyStats

- O MyStats não é um módulo separado: cada módulo principal (MyFun, MyBody, MySkills) tem o seu, só com as estatísticas dele. O myHub mostra apenas os três módulos.
- No fluxo de cada módulo (`public/myFun.php` etc.) fica a função `mystats($usuario_id)`, chamada quando o endereço tem `?tela=stats`. Ela monta os dados e chama `exibir(["<modulo>/stats"], ...)`. O link **MyStats** fica na tela inicial do módulo.
- As consultas ficam no CRUD do próprio módulo, com prefixo `<modulo>_stats_`, como `myfun_stats_situacao` em `src/db/myFun.php`. O template fica em `src/front/<modulo>/stats.php`.
- Funções comuns ficam em `src/funcoes/stats.php`: `stats_anos()` (opções do seletor), `stats_periodo()` (valida o período e devolve início incluso, fim excluso e texto) e `com_barras()`.
- O período usa o padrão de filtro: `pagina=<menu do módulo>` e `filtro[periodo]`, com a chave `<menu>:stats` na sessão. `12m` são os últimos 12 meses, contando o atual, ou um ano. Valores fora da lista voltam para `12m`.
- MyFun: concluídos e horas são totais do período por categoria (`GROUP BY h.nome`). A função `mystats_por_categoria()` completa com zero as categorias sem dados, na ordem de `SECOES`.
- MyBody: resumo de todos os hobbies (treinos, tempo e intensidade com `COUNT(*) FILTER (WHERE ...)`) e um bloco por hobby com treinos no período, conforme o tipo. Musculação: evolução de carga por exercício (`jsonb_array_elements`; nomes juntados por `lower(trim(nome))` e exibidos pela grafia mais usada, com `mode()`; primeira e última carga com `array_agg(... ORDER BY data)[1]`). Distâncias: total, maior e média; o ritmo e a velocidade usam só o tempo dos treinos com distância (`metricas ? 'distancia_km'`). Luta: treinos e tempo por tipo de treino, com as quatro opções sempre visíveis. O link MyStats da lista de hobbies vem da chave `stats_url`.
- MySkills: resumo por hobby (sessões, tempo), tempo de todos os hobbies por mês (`generate_series`, rótulo com `mes_br()` de `stats.php`) e um bloco por hobby: sequência atual e recorde (só por hobby, sobre todo o histórico; a sequência que terminou ontem ainda vale hoje, com o aviso "pratique hoje para manter"), média por sessão, dia da semana mais praticado (`DIAS_SEMANA` em `myskills_dados.php`), maior pausa no período (`LAG`) e metas ativas atingidas agora (`mystats_metas()`, que reaproveita `metas_get` e `metas_progresso`). As técnicas SQL estão em `padroes-sql`, seção "Consultas de estatística".
- Se alguma estatística precisar de série por mês, use `generate_series($inicio, $fim - 1 mês, 1 mês)` com `LEFT JOIN`, para que meses sem atividade apareçam com zero.
- As barras são `<span class="barra-grafico">` com largura em % do maior valor da tabela. Gráficos com biblioteca ficam para a fase 4.
- Definições do MyFun usadas em mais de um lugar (`SECOES`, `STATUS`, `SITUACOES_ENCERRADAS`) ficam em `src/funcoes/myfun_dados.php`.

## Metas do MySkills

- Ficam num bloco "Metas" no topo da página de cada hobby do MySkills (`src/front/mySkills/registros.php`), com "+ Nova Meta", e as ações `meta_cad`, `meta_up`, `meta_del` e `meta_concluir` no fluxo `public/mySkills.php`. O CRUD é `metas_*` em `src/db/mySkills.php`, sempre com `hobby_id` e `usuario_id`.
- Três tipos, definidos em `src/funcoes/myskills_dados.php` (`METAS_TIPOS`, `METAS_UNIDADES`, `METAS_PERIODOS`) e guardados pela `unidade`: tempo (`minutos`, alvo digitado em HH:MM até 999:59), sessões (`sessoes`, 1 a 999) e concluir (`itens`, sempre `periodo = 'unica'` e alvo 1, marcada à mão em `concluida_em`).
- Períodos: dia = hoje; semana = segunda a domingo (`date_trunc('week')`); mês = mês do calendário; única = da data de início até a data limite (ou sem fim). O progresso conta as sessões de `sessoes_pratica` a partir da maior entre o início do período e o `data_inicio` da meta, com `CROSS JOIN LATERAL` para a janela e `LEFT JOIN LATERAL` para a soma.
- "Hoje" vem do PHP (`date("Y-m-d")`, no fuso `APP_TIMEZONE`, padrão America/Sao_Paulo, aplicado em `src/includes/app.php`), porque o banco roda em UTC. Não use `CURRENT_DATE` para regras que dependem do dia do usuário.
- `metas_progresso()` devolve texto, porcentagem (até 100), atingida e janela. Metas com data limite passada ficam "Encerradas"; metas desmarcadas como ativas aparecem "(pausada)". Com erro de validação, o formulário volta aberto com o que foi digitado.
- `public/js/metas.js` mostra só os campos do tipo escolhido (blocos com `data-meta="tempo sessoes"`), desativa os escondidos e torna obrigatórios os visíveis. Campos de tempo com limite diferente de 99 horas usam `data-tempo-max` no HTML e `hhmm_para_minutos($texto, $max_horas)` no PHP.

## Paginação

- As três listas principais (itens de cada seção do MyFun, treinos do MyBody e sessões do MySkills) são paginadas no servidor, com 20 registros por página (`POR_PAGINA` em `src/funcoes/paginacao.php`). Listas pequenas (hobbies, metas, sessões de um item do MyFun) não são paginadas.
- A página vai no endereço (`&p=2`) e é lida por `pagina_atual()`; valores inválidos viram 1. `pagina_url($url, $p)` monta o endereço (a página 1 fica sem `p`).
- No fluxo, `$lista_url` é o endereço da lista sem página e `$voltar = pagina_url($lista_url, pagina_atual())`. Editar, excluir e atualizar usam `$voltar` e continuam na mesma página. Filtro, ordenação e cadastro usam `$lista_url` e voltam para a página 1.
- A busca usa `[$registros, $paginacao] = paginacao_buscar(fn($pagina) => registros_get(..., $filtro, $pagina), $lista_url)`. Se a página pedida passou do fim (por exemplo, depois de excluir o último registro dela), `paginacao_buscar` redireciona para a última página que existe.
- No template, o contador é `paginacao_texto($paginacao, "item(ns)")` ("Mostrando 21–40 de 57 item(ns)") e a navegação é `require __DIR__ . "/../layout/paginacao.php"`, logo abaixo da tabela: anterior, próxima, primeira, última e duas páginas de cada lado da atual, com "…" nos saltos.
