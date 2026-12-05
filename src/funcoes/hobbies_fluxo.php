<?php

require __DIR__ . "/../db/hobbies.php";

// Trata os formulários de hobby, que são iguais no MyBody e no MySkills.
// $tipos: tipos de atividade aceitos (só o MyBody passa). Vazio, o hobby não tem tipo.
function hobbies_processar($usuario_id, $categoria, $tabela, $pagina, $tipos = [])
{
    $acao = $_POST["acao"] ?? "";
    $hobby_id = (int) ($_POST["hobby_id"] ?? 0);
    $resposta = ["erro" => null, "confirmar" => null];

    if($acao === "hobby_del")
    {
        $hobby = hobby_get($usuario_id, $categoria, $hobby_id);
        if(!$hobby)
            redirecionar($pagina);

        $total = hobbies_total_registros($tabela, $hobby_id);
        if($total > 0 && !isset($_POST["confirmado"]))
        {
            $hobby["total"] = $total;
            $resposta["confirmar"] = $hobby;
            return $resposta;
        }

        hobbies_del($usuario_id, $categoria, $tabela, $hobby_id);
        redirecionar($pagina);
    }

    if($acao === "hobby_cad" || $acao === "hobby_up")
    {
        $nome = trim($_POST["nome"] ?? "");
        $descricao = texto_ou_null($_POST["descricao"] ?? "");
        $tipo = $tipos ? texto_ou_null($_POST["tipo_atividade"] ?? "") : null;
        $atual = $acao === "hobby_up" ? hobby_get($usuario_id, $categoria, $hobby_id) : null;

        if($nome === "")
            $resposta["erro"] = "Informe o nome do hobby.";
        elseif(hobbies_nome_existe($usuario_id, $nome, $hobby_id))
            $resposta["erro"] = "Você já tem um hobby com esse nome.";
        elseif($tipos && ($tipo === null || !isset($tipos[$tipo])))
            $resposta["erro"] = "Escolha o tipo de atividade.";
        // Trocar o tipo de um hobby com treinos deixaria as métricas gravadas sem sentido.
        // A exceção é definir o tipo pela primeira vez, em hobbies criados antes dele existir.
        elseif($atual && $atual["tipo_atividade"] !== null && $atual["tipo_atividade"] !== $tipo
            && hobbies_total_registros($tabela, $hobby_id) > 0)
            $resposta["erro"] = "Este hobby já tem treinos, então o tipo não pode mudar.";
        else
        {
            if($acao === "hobby_cad")
                hobbies_cad($usuario_id, $categoria, $nome, $descricao, $tipo);
            else
                hobbies_up($usuario_id, $categoria, $hobby_id, $nome, $descricao, isset($_POST["ativo"]), $tipo);

            redirecionar($pagina);
        }
    }

    return $resposta;
}

// Dados da tela de lista de hobbies, usados quando nenhum hobby está aberto.
function hobbies_tela_dados($usuario_id, $categoria, $pagina, $menu, $explicacao, $tipos = [])
{
    $filtro = filtros_processar($menu, "hobbies", $pagina);

    return [
        "tipos" => $tipos,
        "pagina" => $pagina,
        "explicacao" => $explicacao,
        "lista_url" => $pagina,
        "menu" => $menu,
        "filtro" => $filtro,
        "hobbies" => hobbies_get($usuario_id, $categoria, $filtro),
        "editar_hobby" => isset($_GET["editar_hobby"])
            ? hobby_get($usuario_id, $categoria, (int) $_GET["editar_hobby"])
            : null,
    ];
}

?>
