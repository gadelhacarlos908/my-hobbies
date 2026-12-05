<?php

require __DIR__ . "/../src/includes/app.php";

$usuario_id = exigir_login();
require __DIR__ . "/../src/funcoes/hobbies_fluxo.php";
require __DIR__ . "/../src/db/mySkills.php";
require __DIR__ . "/../src/funcoes/myskills_dados.php";
require __DIR__ . "/../src/funcoes/stats.php";

const CATEGORIA = "estudo_pratica";
const TABELA = "sessoes_pratica";
const PAGINA = "mySkills.php";

function registros_dados_post()
{
    return [
        "data" => $_POST["data"] ?? "",
        "duracao" => hhmm_para_minutos($_POST["duracao"] ?? ""),
        "descricao_conteudo" => texto_ou_null($_POST["descricao_conteudo"] ?? ""),
        "observacoes" => texto_ou_null($_POST["observacoes"] ?? ""),
    ];
}

function registros_validar($dados)
{
    if(!data_valida($dados["data"]))
        return "Informe uma data válida.";

    if($dados["duracao"] === null || $dados["duracao"] === false)
        return "Informe a duração no formato HH:MM, como 01:30.";

    if($dados["duracao"] <= 0)
        return "A duração precisa ser maior que zero.";

    return null;
}

// Formulário de meta. O alvo depende do tipo: tempo em HH:MM (até 999:59), sessões em
// número e "concluir" é sempre 1, uma vez só. Os campos digitados voltam ao formulário se
// houver erro (valor_tempo e valor_sessoes).
function metas_dados_post()
{
    $tipo = $_POST["tipo"] ?? "";
    $sessoes = filter_var($_POST["valor_sessoes"] ?? "", FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 999]]);

    return [
        "tipo" => $tipo,
        "descricao" => trim($_POST["descricao"] ?? ""),
        "periodo" => $tipo === "concluir" ? "unica" : ($_POST["periodo"] ?? ""),
        "unidade" => METAS_UNIDADES[$tipo] ?? null,
        "valor_alvo" => match($tipo)
        {
            "tempo" => hhmm_para_minutos($_POST["valor_tempo"] ?? "", 999),
            "sessoes" => $sessoes,
            "concluir" => 1,
            default => null,
        },
        "valor_tempo" => $_POST["valor_tempo"] ?? "",
        "valor_sessoes" => $_POST["valor_sessoes"] ?? "",
        "data_inicio" => $_POST["data_inicio"] ?? "",
        "data_fim" => texto_ou_null($_POST["data_fim"] ?? ""),
        // Só existe na edição; no cadastro a meta nasce ativa (padrão do banco).
        "ativa" => isset($_POST["ativa"]) ? "t" : "f",
    ];
}

function metas_validar($dados)
{
    if($dados["descricao"] === "" || mb_strlen($dados["descricao"]) > 200)
        return "Descreva a meta em até 200 caracteres.";

    if(!isset(METAS_TIPOS[$dados["tipo"]]))
        return "Escolha o tipo da meta.";

    if(!isset(METAS_PERIODOS[$dados["periodo"]]))
        return "Escolha o período da meta.";

    if($dados["tipo"] === "tempo" && (!is_int($dados["valor_alvo"]) || $dados["valor_alvo"] <= 0))
        return "Informe o tempo da meta no formato HH:MM, como 05:00 (até 999:59).";

    if($dados["tipo"] === "sessoes" && !is_int($dados["valor_alvo"]))
        return "Informe o número de sessões da meta, de 1 a 999.";

    if(!data_valida($dados["data_inicio"]))
        return "Informe uma data de início válida.";

    if($dados["data_fim"] !== null && !data_valida($dados["data_fim"]))
        return "Informe uma data limite válida ou deixe em branco.";

    if($dados["data_fim"] !== null && $dados["data_fim"] < $dados["data_inicio"])
        return "A data limite não pode ser antes da data de início.";

    return null;
}

// Meta do banco no formato do formulário (para a edição).
function metas_para_form($meta)
{
    $tipo = metas_tipo($meta);

    return [
        "id" => $meta["id"],
        "tipo" => $tipo,
        "descricao" => $meta["descricao"],
        "periodo" => $meta["periodo"],
        "valor_tempo" => $tipo === "tempo" ? minutos_para_hhmm($meta["valor_alvo"]) : "",
        "valor_sessoes" => $tipo === "sessoes" ? $meta["valor_alvo"] : "",
        "data_inicio" => $meta["data_inicio"],
        "data_fim" => $meta["data_fim"],
        "ativa" => $meta["ativa"] === "t",
    ];
}

// MyStats do MySkills: resumo dos hobbies, tempo por mês e um bloco por hobby com sequência de
// dias, média, dia da semana mais praticado, maior pausa e metas. O período vem do filtro
// (pagina=my_skills, chave "stats" na sessão). Sequência e recorde olham todo o histórico.
function mystats($usuario_id)
{
    $url = PAGINA . "?tela=stats";
    $filtro = filtros_processar("my_skills", "stats", $url);
    $anos = stats_anos(myskills_stats_anos($usuario_id));
    [$periodo, $inicio, $fim, $periodo_texto] = stats_periodo($filtro["periodo"] ?? "12m", $anos);
    $hoje = date("Y-m-d");

    $sequencias = array_column(myskills_stats_sequencias($usuario_id, $hoje), null, "hobby_id");
    $pausas = array_column(myskills_stats_pausas($usuario_id, $inicio, $fim), null, "hobby_id");
    $hobbies = [];

    foreach(myskills_stats_resumo($usuario_id, $inicio, $fim) as $hobby)
    {
        $hobby["total"] = (int) $hobby["minutos"];
        $hobby["media"] = $hobby["sessoes"] ? intdiv($hobby["total"], (int) $hobby["sessoes"]) : 0;
        // Hobby sem sessão no período não tem dia da semana (null não pode ser índice de array).
        $hobby["dia_semana"] = $hobby["dia_semana"] === null ? null : DIAS_SEMANA[$hobby["dia_semana"]];
        $hobby["sequencia"] = $sequencias[$hobby["id"]] ?? null;
        $hobby["pausa"] = $pausas[$hobby["id"]] ?? null;
        $hobby["metas"] = mystats_metas($usuario_id, $hobby["id"], $hoje);
        $hobbies[] = $hobby;
    }

    $meses = myskills_stats_meses($usuario_id, $inicio, $fim);

    foreach($meses as &$mes)
        $mes["total"] = (int) $mes["minutos"];
    unset($mes);

    exibir(["mySkills/stats"], [
        "titulo" => "MySkills: MyStats",
        "menu" => "my_skills",
        "lista_url" => $url,
        "anos" => $anos,
        "periodo" => $periodo,
        "periodo_texto" => $periodo_texto,
        "hobbies" => com_barras($hobbies),
        "meses" => com_barras($meses),
    ]);
}

// Metas ativas do hobby que ainda valem (sem data limite passada) e quantas estão atingidas agora.
function mystats_metas($usuario_id, $hobby_id, $hoje)
{
    $resultado = ["ativas" => 0, "atingidas" => 0];

    foreach(metas_get($usuario_id, $hobby_id, $hoje) as $meta)
    {
        $progresso = metas_progresso($meta, $hoje);

        if($meta["ativa"] !== "t" || $progresso["encerrada"])
            continue;

        $resultado["ativas"]++;
        $resultado["atingidas"] += $progresso["atingida"] ? 1 : 0;
    }

    return $resultado;
}

if(($_GET["tela"] ?? "") === "stats")
    mystats($usuario_id);

$hobby_id = (int) ($_GET["hobby_id"] ?? 0);
$hobby = $hobby_id ? hobby_get($usuario_id, CATEGORIA, $hobby_id) : null;

if($hobby_id && !$hobby)
    redirecionar(PAGINA);

$resposta = hobbies_processar($usuario_id, CATEGORIA, TABELA, PAGINA);
$erro = $resposta["erro"];
$acao = $_POST["acao"] ?? "";
$lista_url = PAGINA . "?hobby_id=$hobby_id";
// $voltar mantém a página atual da lista: editar ou excluir na página 3 volta para a página 3.
// Filtrar, ordenar e cadastrar usam $lista_url e voltam para a página 1.
$voltar = pagina_url($lista_url, pagina_atual());

if($hobby && $acao === "registro_del")
{
    registros_del($usuario_id, (int) ($_POST["registro_id"] ?? 0));
    redirecionar($voltar);
}

if($hobby && ($acao === "registro_cad" || $acao === "registro_up"))
{
    $dados = registros_dados_post();
    $erro = registros_validar($dados);

    if(!$erro)
    {
        if($acao === "registro_cad")
            registros_cad($usuario_id, $hobby_id, $dados);
        else
            registros_up($usuario_id, (int) ($_POST["registro_id"] ?? 0), $dados);

        redirecionar($acao === "registro_cad" ? $lista_url : $voltar);
    }
}

// ===== Metas =====
$meta_id = (int) ($_POST["meta_id"] ?? 0);
$meta_erro = false;

if($hobby && $acao === "meta_del")
{
    metas_del($usuario_id, $hobby_id, $meta_id);
    redirecionar($voltar);
}

if($hobby && $acao === "meta_concluir")
{
    metas_concluir($usuario_id, $hobby_id, $meta_id, ($_POST["concluida"] ?? "") === "1" ? "t" : "f");
    redirecionar($voltar);
}

if($hobby && ($acao === "meta_cad" || $acao === "meta_up"))
{
    $meta_dados = metas_dados_post();
    $erro = metas_validar($meta_dados);

    if(!$erro)
    {
        if($acao === "meta_cad")
            metas_cad($usuario_id, $hobby_id, $meta_dados);
        else
            metas_up($usuario_id, $hobby_id, $meta_id, $meta_dados);

        redirecionar($voltar);
    }

    $meta_erro = true;
}

if(!$hobby)
{
    $explicacao = "Um hobby agrupa suas sessões. Crie um hobby, como Violão ou Inglês, e abra-o para cadastrar as sessões.";
    $dados_tela = hobbies_tela_dados($usuario_id, CATEGORIA, PAGINA, "my_skills", $explicacao);

    exibir(["hobbies/lista"], $dados_tela + [
        "titulo" => "MySkills",
        "erro" => $erro,
        "confirmar" => $resposta["confirmar"],
        "form_aberto" => $dados_tela["editar_hobby"] || $erro,
        "stats_url" => PAGINA . "?tela=stats",
    ]);
}

$filtro = filtros_processar("my_skills", $hobby_id, $lista_url);
[$registros, $paginacao] = paginacao_buscar(fn($pagina) => registros_get($usuario_id, $hobby_id, $filtro, $pagina), $lista_url);
$editar = null;

foreach($registros as $registro)
    if((int) $registro["id"] === (int) ($_GET["editar"] ?? 0))
        $editar = $registro;

// "Hoje" no fuso do usuário, para o período das metas.
$hoje = date("Y-m-d");
$metas = metas_get($usuario_id, $hobby_id, $hoje);
$meta_form = null;

foreach($metas as $i => $meta)
{
    $metas[$i]["tipo"] = metas_tipo($meta);
    $metas[$i]["progresso"] = metas_progresso($meta, $hoje);

    if((int) $meta["id"] === (int) ($_GET["editar_meta"] ?? 0))
        $meta_form = metas_para_form($meta);
}

// Com erro, o formulário volta com o que foi digitado.
if($meta_erro)
    $meta_form = ["id" => $acao === "meta_up" ? $meta_id : null, "ativa" => $meta_dados["ativa"] === "t"] + $meta_dados;

exibir(["mySkills/registros"], [
    "titulo" => "MySkills: " . $hobby["nome"],
    "erro" => $erro,
    "registros" => $registros,
    "paginacao" => $paginacao,
    "editar" => $editar,
    "form_aberto" => $editar || ($erro && in_array($acao, ["registro_cad", "registro_up"], true)),
    "voltar" => $voltar,
    "lista_url" => $lista_url,
    "menu" => "my_skills",
    "filtro" => $filtro,
    "metas" => $metas,
    "meta_form" => $meta_form,
    "scripts" => ["js/tempo.js", "js/metas.js"],
]);

?>
