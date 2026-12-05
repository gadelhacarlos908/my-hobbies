<?php

require __DIR__ . "/../src/includes/app.php";

$usuario_id = exigir_login();
require __DIR__ . "/../src/db/myFun.php";
require __DIR__ . "/../src/funcoes/myfun_dados.php";
require __DIR__ . "/../src/funcoes/stats.php";

const PAGINA = "myFun.php";

// MyStats do MyFun: situação dos itens, média das notas, concluídos e horas por categoria.
// O período vem do filtro (pagina=my_fun, chave "stats" na sessão).
function mystats($usuario_id)
{
    $url = PAGINA . "?tela=stats";
    $filtro = filtros_processar("my_fun", "stats", $url);
    $anos = stats_anos(myfun_stats_anos($usuario_id));
    [$periodo, $inicio, $fim, $periodo_texto] = stats_periodo($filtro["periodo"] ?? "12m", $anos);

    exibir(["myFun/stats"], [
        "titulo" => "MyFun: MyStats",
        "menu" => "my_fun",
        "lista_url" => $url,
        "anos" => $anos,
        "periodo" => $periodo,
        "periodo_texto" => $periodo_texto,
        "secoes" => SECOES,
        "status" => STATUS,
        "por_situacao" => myfun_stats_situacao($usuario_id),
        "medias" => myfun_stats_medias($usuario_id),
        "concluidos" => mystats_por_categoria(myfun_stats_concluidos($usuario_id, $inicio, $fim)),
        "minutos" => mystats_por_categoria(myfun_stats_minutos($usuario_id, $inicio, $fim)),
    ]);
}

// Uma linha por categoria do MyFun, na ordem de SECOES, com zero onde a consulta não trouxe nada.
function mystats_por_categoria($totais)
{
    $linhas = [];

    foreach(SECOES as $secao)
        $linhas[] = ["categoria" => $secao["nome"], "total" => (int) ($totais[$secao["nome"]] ?? 0)];

    return com_barras($linhas);
}

function registros_dados_post($secao)
{
    $tipos = array_keys($secao["tipos"]);

    return [
        "titulo" => trim($_POST["titulo"] ?? ""),
        "tipo" => count($tipos) === 1 ? $tipos[0] : ($_POST["tipo"] ?? ""),
        "status" => $_POST["status"] ?? "",
        "data_inicio" => texto_ou_null($_POST["data_inicio"] ?? ""),
    ];
}

// A situação só é escolhida no cadastro. Depois, muda pelo Atualizar.
function registros_validar($secao, $dados, $acao)
{
    if($dados["titulo"] === "")
        return "Informe o título.";

    if(!isset($secao["tipos"][$dados["tipo"]]))
        return "Escolha um tipo válido.";

    if($acao === "registro_cad" && !isset(STATUS[$dados["status"]]))
        return "Escolha uma situação válida.";

    if($dados["data_inicio"] !== null && !data_valida($dados["data_inicio"]))
        return "Informe uma data de início válida.";

    return null;
}

// Review e data de conclusão só valem quando a situação é Concluído ou Abandonado.
// Nas outras, são descartadas mesmo que cheguem no POST.
function avaliacoes_dados_post($status)
{
    $nota = texto_ou_null($_POST["nota"] ?? "");
    $encerrado = in_array($status, SITUACOES_ENCERRADAS, true);

    return [
        "nota" => $nota === null ? null : str_replace(",", ".", $nota),
        "review" => $encerrado ? texto_ou_null($_POST["review"] ?? "") : null,
        "data_conclusao" => $encerrado ? texto_ou_null($_POST["data_conclusao"] ?? "") : null,
    ];
}

function avaliacoes_vazia($dados)
{
    return $dados["nota"] === null && $dados["review"] === null && $dados["data_conclusao"] === null;
}

function avaliacoes_validar($dados)
{
    if(avaliacoes_vazia($dados))
        return "Informe a nota, o review ou a data de conclusão.";

    if($dados["nota"] !== null)
    {
        $nota = is_numeric($dados["nota"]) ? (float) $dados["nota"] : -1;

        if($nota < 0 || $nota > 10 || fmod($nota * 2, 1) !== 0.0)
            return "A nota vai de 0 a 10, de meio em meio ponto.";
    }

    if($dados["data_conclusao"] !== null && !data_valida($dados["data_conclusao"]))
        return "Informe uma data de conclusão válida.";

    return null;
}

// A duração chega em HH:MM e vai para o banco em minutos.
function sessoes_dados_post()
{
    return [
        "data" => $_POST["data"] ?? "",
        "duracao" => hhmm_para_minutos($_POST["duracao"] ?? ""),
        "observacoes" => texto_ou_null($_POST["observacoes"] ?? ""),
    ];
}

function sessoes_validar($dados)
{
    if(!data_valida($dados["data"]))
        return "Informe uma data válida.";

    if($dados["duracao"] === null || $dados["duracao"] === false)
        return "Informe a duração no formato HH:MM, como 01:30.";

    if($dados["duracao"] <= 0)
        return "Informe quanto tempo durou a sessão.";

    return null;
}

if(($_GET["tela"] ?? "") === "stats")
    mystats($usuario_id);

$chave = $_GET["secao"] ?? "";
$secao = SECOES[$chave] ?? null;

if(!$secao)
{
    exibir(["myFun/secoes"], [
        "titulo" => "MyFun",
        "secoes" => SECOES,
        "totais" => secoes_totais($usuario_id),
    ]);
}

$hobby_id = secao_hobby_id($usuario_id, $secao["nome"], false);
$acao = $_POST["acao"] ?? "";
$lista_url = PAGINA . "?secao=$chave";
// $voltar mantém a página atual da lista: editar ou excluir na página 3 volta para a página 3.
// Filtrar, ordenar e cadastrar usam $lista_url e voltam para a página 1.
$voltar = pagina_url($lista_url, pagina_atual());
$erro = null;
$confirmar_item = null;

if($hobby_id && $acao === "registro_del")
{
    $registro_id = (int) ($_POST["registro_id"] ?? 0);
    $total = registros_total_dependentes($usuario_id, $registro_id);

    if($total > 0 && !isset($_POST["confirmado"]))
        $confirmar_item = ["id" => $registro_id, "total" => $total];
    else
    {
        registros_del($usuario_id, $hobby_id, $registro_id);
        redirecionar($voltar);
    }
}

if($acao === "registro_cad" || ($hobby_id && $acao === "registro_up"))
{
    $dados = registros_dados_post($secao);
    $avaliacao = avaliacoes_dados_post($dados["status"]);
    $erro = registros_validar($secao, $dados, $acao);

    if(!$erro && $acao === "registro_cad" && !avaliacoes_vazia($avaliacao))
        $erro = avaliacoes_validar($avaliacao);

    if(!$erro && $acao === "registro_cad")
    {
        $hobby_id = secao_hobby_id($usuario_id, $secao["nome"], true);

        if(!$hobby_id)
            $erro = "Já existe um hobby chamado " . $secao["nome"] . " em outra categoria.";
    }

    if(!$erro)
    {
        if($acao === "registro_cad")
            registros_cad($usuario_id, $hobby_id, $dados, avaliacoes_vazia($avaliacao) ? null : $avaliacao);
        else
            registros_up($usuario_id, $hobby_id, (int) ($_POST["registro_id"] ?? 0), $dados);

        redirecionar($acao === "registro_cad" ? $lista_url : $voltar);
    }
}

// Atualizar: nova situação e, opcionalmente, uma linha no histórico (nota, review, conclusão).
if($hobby_id && $acao === "registro_atualizar")
{
    $item_id = (int) ($_POST["item_id"] ?? 0);
    $status_atual = registros_status_get($usuario_id, $hobby_id, $item_id);
    $status = $_POST["status"] ?? "";
    $avaliacao = avaliacoes_dados_post($status);

    if($status_atual === null)
        redirecionar($voltar);

    if(!isset(STATUS[$status]))
        $erro = "Escolha uma situação válida.";
    elseif(avaliacoes_vazia($avaliacao) && $status === $status_atual)
        $erro = "Mude a situação ou informe a nota, o review ou a data de conclusão.";
    elseif(!avaliacoes_vazia($avaliacao))
        $erro = avaliacoes_validar($avaliacao);

    if(!$erro)
    {
        registros_atualizar($usuario_id, $hobby_id, $item_id, $status, avaliacoes_vazia($avaliacao) ? null : $avaliacao);

        // Depois de salvar, volta para a lista com o formulário fechado.
        aviso_definir("Item atualizado.");
        redirecionar($voltar);
    }
}

// Sessões de consumo: o tempo de cada vez que o item foi jogado, lido ou assistido.
if($hobby_id && in_array($acao, ["sessao_cad", "sessao_up", "sessao_del"], true))
{
    $item_id = (int) ($_POST["item_id"] ?? 0);
    $sessao_id = (int) ($_POST["sessao_id"] ?? 0);

    if($acao === "sessao_del")
    {
        sessoes_del($usuario_id, $item_id, $sessao_id);
        redirecionar("$voltar&ver=$item_id");
    }

    $dados = sessoes_dados_post();
    $erro = sessoes_validar($dados);

    if(!$erro)
    {
        if($acao === "sessao_cad")
            sessoes_cad($usuario_id, $hobby_id, $item_id, $dados);
        else
            sessoes_up($usuario_id, $item_id, $sessao_id, $dados);

        redirecionar("$voltar&ver=$item_id");
    }
}

$filtro = filtros_processar("my_fun", $chave, $lista_url);
[$registros, $paginacao] = $hobby_id
    ? paginacao_buscar(fn($pagina) => registros_get($usuario_id, $hobby_id, $filtro, $pagina), $lista_url)
    : [[], paginacao_dados(0, 1, $lista_url)];
$editar = null;
$ver = null;
$ver_id = (int) ($_GET["ver"] ?? $_POST["item_id"] ?? 0);

foreach($registros as $registro)
{
    if((int) $registro["id"] === (int) ($_GET["editar"] ?? 0))
        $editar = $registro;

    if((int) $registro["id"] === $ver_id)
        $ver = $registro;
}

$sessoes = $ver ? sessoes_get($usuario_id, (int) $ver["id"]) : [];
$editar_sessao = null;

foreach($sessoes as $sessao)
    if((int) $sessao["id"] === (int) ($_GET["editar_sessao"] ?? 0))
        $editar_sessao = $sessao;

exibir(["myFun/itens"], [
    "titulo" => "MyFun: " . $secao["nome"],
    "erro" => $erro,
    "secao" => $secao,
    "status" => STATUS,
    "registros" => $registros,
    "paginacao" => $paginacao,
    "editar" => $editar,
    "form_aberto" => $editar || ($erro && in_array($acao, ["registro_cad", "registro_up"], true)),
    "ver" => $ver,
    "historico" => $ver ? avaliacoes_get($usuario_id, (int) $ver["id"]) : [],
    "sessoes" => $sessoes,
    "editar_sessao" => $editar_sessao,
    "sessao_form_aberto" => $editar_sessao || ($erro && in_array($acao, ["sessao_cad", "sessao_up"], true)),
    "voltar" => $voltar,
    "confirmar_item" => $confirmar_item,
    "lista_url" => $lista_url,
    "menu" => "my_fun",
    "filtro" => $filtro,
    "scripts" => ["js/situacao.js", "js/tempo.js"],
]);

?>
