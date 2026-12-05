<?php

require __DIR__ . "/../src/includes/app.php";

$usuario_id = exigir_login();
require __DIR__ . "/../src/funcoes/hobbies_fluxo.php";
require __DIR__ . "/../src/funcoes/mybody_dados.php";
require __DIR__ . "/../src/db/myBody.php";
require __DIR__ . "/../src/funcoes/stats.php";

const CATEGORIA = "atividade_fisica";
const TABELA = "registros_atividade";
const PAGINA = "myBody.php";
const INTENSIDADES = ["baixa", "moderada", "alta"];

function registros_dados_post()
{
    return [
        "data" => $_POST["data"] ?? "",
        "duracao" => hhmm_para_minutos($_POST["duracao"] ?? ""),
        "intensidade" => texto_ou_null($_POST["intensidade"] ?? ""),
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

    if($dados["intensidade"] !== null && !in_array($dados["intensidade"], INTENSIDADES, true))
        return "Escolha uma intensidade válida.";

    return null;
}

// Número digitado ("12,5" ou "12.5") dentro de um intervalo, ou null se vazio.
// Devolve false quando o valor é inválido.
function numero_post($valor, $minimo, $maximo, $inteiro)
{
    $valor = str_replace(",", ".", trim((string) $valor));

    if($valor === "")
        return null;

    if($inteiro ? !ctype_digit($valor) : !is_numeric($valor))
        return false;

    $numero = $inteiro ? (int) $valor : (float) $valor;

    return $numero >= $minimo && $numero <= $maximo ? $numero : false;
}

// Lê as métricas do formulário conforme o tipo do hobby e devolve [array das métricas, erro].
// Campos vazios não entram no JSON.
function metricas_dados_post($tipo)
{
    $metricas = [];

    if($tipo === "musculacao")
    {
        $linhas = $_POST["exercicios"] ?? [];

        foreach(is_array($linhas) ? $linhas : [] as $linha)
        {
            if(!is_array($linha))
                continue;

            $nome = trim((string) ($linha["nome"] ?? ""));

            // O tempo do exercício é digitado em HH:MM e gravado em minutos, de 1 a 600 (10:00).
            $tempo = hhmm_para_minutos($linha["tempo"] ?? "");

            if(is_int($tempo) && ($tempo < 1 || $tempo > 600))
                $tempo = false;

            $exercicio = [
                "series" => numero_post($linha["series"] ?? "", 1, 999, true),
                "repeticoes" => numero_post($linha["repeticoes"] ?? "", 1, 999, true),
                "carga_kg" => numero_post($linha["carga_kg"] ?? "", 0, 1000, false),
                "tempo_min" => $tempo,
            ];

            // Linha toda vazia é ignorada.
            if($nome === "" && !array_filter($exercicio, fn($v) => $v !== null))
                continue;

            if($nome === "")
                return [[], "Informe o nome de cada exercício."];

            if(mb_strlen($nome) > 100)
                return [[], "O nome do exercício pode ter até 100 caracteres."];

            if(in_array(false, $exercicio, true))
                return [[], "Em $nome: séries e repetições de 1 a 999, carga de 0 a 1000 kg e tempo de 00:01 a 10:00 (HH:MM)."];

            $metricas["exercicios"][] = ["nome" => $nome] + array_filter($exercicio, fn($v) => $v !== null);
        }

        if(count($metricas["exercicios"] ?? []) > 30)
            return [[], "Um treino pode ter até 30 exercícios."];
    }

    if(in_array($tipo, ATIVIDADES_DISTANCIA_KM, true))
    {
        $km = numero_post($_POST["distancia_km"] ?? "", 0.01, 1000, false);

        if($km === false)
            return [[], "A distância vai de 0,01 a 1000 km."];

        if($km !== null)
            $metricas["distancia_km"] = $km;
    }

    if($tipo === "natacao")
    {
        $metros = numero_post($_POST["distancia_m"] ?? "", 1, 100000, true);

        if($metros === false)
            return [[], "A distância vai de 1 a 100000 metros, em número inteiro."];

        if($metros !== null)
            $metricas["distancia_m"] = $metros;
    }

    if($tipo === "luta")
    {
        $treino = texto_ou_null($_POST["tipo_treino"] ?? "");

        if($treino !== null && !isset(TIPOS_TREINO_LUTA[$treino]))
            return [[], "Escolha um tipo de treino válido."];

        if($treino !== null)
            $metricas["tipo_treino"] = $treino;
    }

    $texto = texto_ou_null($_POST["metricas"] ?? "");

    if($texto !== null)
        $metricas["texto"] = $texto;

    return [$metricas, null];
}

// MyStats do MyBody: resumo de todos os hobbies e um bloco por hobby com as estatísticas do tipo dele.
// O período vem do filtro (pagina=my_body, chave "stats" na sessão).
function mystats($usuario_id)
{
    $url = PAGINA . "?tela=stats";
    $filtro = filtros_processar("my_body", "stats", $url);
    $anos = stats_anos(mybody_stats_anos($usuario_id));
    [$periodo, $inicio, $fim, $periodo_texto] = stats_periodo($filtro["periodo"] ?? "12m", $anos);

    $distancias = array_column(mybody_stats_distancias($usuario_id, $inicio, $fim), null, "hobby_id");
    $hobbies = [];

    foreach(mybody_stats_resumo($usuario_id, $inicio, $fim) as $hobby)
    {
        $hobby["tipo"] = $hobby["tipo_atividade"] ?? "outro";
        $hobby["tipo_nome"] = TIPOS_ATIVIDADE[$hobby["tipo"]];
        $hobby["total"] = (int) $hobby["minutos"];
        $hobby["distancia"] = mystats_distancia($hobby["tipo"], $distancias[$hobby["id"]] ?? null);
        $hobby["luta"] = [];
        $hobby["cargas"] = [];
        $hobbies[$hobby["id"]] = $hobby;
    }

    // Luta: as quatro opções aparecem sempre, com zero quando não houve treino daquele tipo.
    foreach($hobbies as $id => $hobby)
        if($hobby["tipo"] === "luta")
            foreach(TIPOS_TREINO_LUTA as $valor => $rotulo)
                $hobbies[$id]["luta"][$valor] = ["rotulo" => $rotulo, "treinos" => 0, "minutos" => 0];

    foreach(mybody_stats_luta($usuario_id, $inicio, $fim) as $linha)
    {
        $chave = $linha["tipo_treino"] ?? "nao_informado";
        $hobbies[$linha["hobby_id"]]["luta"][$chave] = [
            "rotulo" => TIPOS_TREINO_LUTA[$chave] ?? "Não informado",
            "treinos" => (int) $linha["treinos"],
            "minutos" => (int) $linha["minutos"],
        ];
    }

    foreach(mybody_stats_cargas($usuario_id, $inicio, $fim) as $linha)
        $hobbies[$linha["hobby_id"]]["cargas"][] = $linha;

    exibir(["myBody/stats"], [
        "titulo" => "MyBody: MyStats",
        "menu" => "my_body",
        "lista_url" => $url,
        "anos" => $anos,
        "periodo" => $periodo,
        "periodo_texto" => $periodo_texto,
        "hobbies" => com_barras(array_values($hobbies)),
    ]);
}

// Totais de distância de um hobby, com ritmo (corrida) e velocidade (ciclismo) médios calculados
// sobre o tempo dos treinos que têm distância. Null quando o tipo não usa distância ou não há dados.
function mystats_distancia($tipo, $linha)
{
    if(!$linha)
        return null;

    if($tipo === "natacao" && $linha["metros"] !== null)
        return ["total" => number_format($linha["metros"], 0, ",", ".") . " m",
                "maior" => number_format($linha["metros_max"], 0, ",", ".") . " m", "media" => null];

    if(!in_array($tipo, ATIVIDADES_DISTANCIA_KM, true) || $linha["km"] === null)
        return null;

    $km = (float) $linha["km"];
    $minutos = (int) $linha["minutos_km"];
    $media = null;

    if($tipo === "corrida")
    {
        $segundos = (int) round($minutos * 60 / $km);
        $media = "ritmo médio " . sprintf("%d:%02d", intdiv($segundos, 60), $segundos % 60) . " min/km";
    }

    if($tipo === "ciclismo" && $minutos > 0)
        $media = "velocidade média " . numero_br($km / ($minutos / 60)) . " km/h";

    return ["total" => numero_br($km) . " km", "maior" => numero_br((float) $linha["km_max"]) . " km", "media" => $media];
}

if(($_GET["tela"] ?? "") === "stats")
    mystats($usuario_id);

$hobby_id = (int) ($_GET["hobby_id"] ?? 0);
$hobby = $hobby_id ? hobby_get($usuario_id, CATEGORIA, $hobby_id) : null;

if($hobby_id && !$hobby)
    redirecionar(PAGINA);

// Hobbies criados antes dos tipos existirem funcionam como "Outro" até ganharem um tipo.
$tipo = $hobby["tipo_atividade"] ?? "outro";

$resposta = hobbies_processar($usuario_id, CATEGORIA, TABELA, PAGINA, TIPOS_ATIVIDADE);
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
        [$metricas, $erro] = metricas_dados_post($tipo);

        // Um array vazio viraria "[]" (lista) no JSON; a coluna exige um objeto, "{}".
        $dados["metricas"] = json_encode($metricas ?: new stdClass(), JSON_UNESCAPED_UNICODE);
    }

    if(!$erro)
    {
        if($acao === "registro_cad")
            registros_cad($usuario_id, $hobby_id, $dados);
        else
            registros_up($usuario_id, (int) ($_POST["registro_id"] ?? 0), $dados);

        redirecionar($acao === "registro_cad" ? $lista_url : $voltar);
    }
}

if(!$hobby)
{
    $explicacao = "Um hobby agrupa seus treinos. Crie um hobby, escolha o tipo de atividade e abra-o para cadastrar os treinos.";
    $dados_tela = hobbies_tela_dados($usuario_id, CATEGORIA, PAGINA, "my_body", $explicacao, TIPOS_ATIVIDADE);

    exibir(["hobbies/lista"], $dados_tela + [
        "titulo" => "MyBody",
        "erro" => $erro,
        "confirmar" => $resposta["confirmar"],
        "form_aberto" => $dados_tela["editar_hobby"] || $erro,
        "stats_url" => PAGINA . "?tela=stats",
    ]);
}

$filtro = filtros_processar("my_body", $hobby_id, $lista_url);
[$registros, $paginacao] = paginacao_buscar(fn($pagina) => registros_get($usuario_id, $hobby_id, $filtro, $pagina), $lista_url);
$editar = null;

foreach($registros as &$registro)
{
    $registro["metricas"] = json_decode($registro["metricas"], true) ?: [];
    $registro["resumo"] = metricas_resumo($tipo, $registro["metricas"], (int) $registro["duracao_minutos"]);

    if((int) $registro["id"] === (int) ($_GET["editar"] ?? 0))
        $editar = $registro;
}
unset($registro);

exibir(["myBody/registros"], [
    "titulo" => "MyBody: " . $hobby["nome"],
    "erro" => $erro,
    "registros" => $registros,
    "paginacao" => $paginacao,
    "editar" => $editar,
    "form_aberto" => $editar || ($erro && in_array($acao, ["registro_cad", "registro_up"], true)),
    "voltar" => $voltar,
    "intensidades" => INTENSIDADES,
    "tipo" => $tipo,
    "tipo_nome" => TIPOS_ATIVIDADE[$tipo],
    "tipos_luta" => TIPOS_TREINO_LUTA,
    "lista_url" => $lista_url,
    "menu" => "my_body",
    "filtro" => $filtro,
    "scripts" => $tipo === "musculacao" ? ["js/tempo.js", "js/exercicios.js"] : ["js/tempo.js"],
]);

?>
