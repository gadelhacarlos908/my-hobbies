<?php

// $filtro: situacao (ativo ou arquivado), ordem (nome ou situacao) e dir.
function hobbies_get($usuario_id, $categoria, $filtro)
{
    $parametros = [$usuario_id, $categoria];
    $where = "";

    if(in_array($filtro["situacao"] ?? "", ["ativo", "arquivado"], true))
        sql_filtro($where, $parametros, "ativo = ({v} = 'ativo')", $filtro["situacao"]);

    $ordem = match($filtro["ordem"] ?? "")
    {
        "nome" => "nome",
        "situacao" => "NOT ativo",
        default => null,
    };

    $query = "SELECT id, nome, descricao, ativo, tipo_atividade
              FROM hobbies
              WHERE usuario_id = $1 AND categoria = $2$where
              ORDER BY " . sql_ordem($ordem, $filtro, "ativo DESC, nome");

    return selectDB($query, $parametros);
}

function hobby_get($usuario_id, $categoria, $hobby_id)
{
    $query = "SELECT id, nome, descricao, ativo, tipo_atividade
              FROM hobbies
              WHERE id = $1 AND usuario_id = $2 AND categoria = $3";

    $hobbies = selectDB($query, [$hobby_id, $usuario_id, $categoria]);

    return $hobbies[0] ?? null;
}

function hobbies_nome_existe($usuario_id, $nome, $ignorar_id)
{
    $query = "SELECT 1 FROM hobbies WHERE usuario_id = $1 AND nome = $2 AND id <> $3";

    return !empty(selectDB($query, [$usuario_id, $nome, $ignorar_id]));
}

// $tipo_atividade só é usado no MyBody; nas outras categorias fica null.
function hobbies_cad($usuario_id, $categoria, $nome, $descricao, $tipo_atividade)
{
    $query = "INSERT INTO hobbies (usuario_id, nome, categoria, descricao, tipo_atividade) VALUES ($1, $2, $3, $4, $5)";

    executarDB($query, [$usuario_id, $nome, $categoria, $descricao, $tipo_atividade]);
}

function hobbies_up($usuario_id, $categoria, $hobby_id, $nome, $descricao, $ativo, $tipo_atividade)
{
    $query = "UPDATE hobbies SET nome = $1, descricao = $2, ativo = $3, tipo_atividade = $4
              WHERE id = $5 AND usuario_id = $6 AND categoria = $7";

    executarDB($query, [$nome, $descricao, $ativo, $tipo_atividade, $hobby_id, $usuario_id, $categoria]);
}

// $tabela vem sempre de uma constante da página, nunca do usuário.
function hobbies_total_registros($tabela, $hobby_id)
{
    $query = "SELECT (SELECT COUNT(*) FROM $tabela WHERE hobby_id = $1)
                   + (SELECT COUNT(*) FROM metas WHERE hobby_id = $1) AS total";

    $total = selectDB($query, [$hobby_id]);

    return (int) $total[0]["total"];
}

function hobbies_del($usuario_id, $categoria, $tabela, $hobby_id)
{
    executarDB("BEGIN");

    try
    {
        $query = "DELETE FROM $tabela WHERE hobby_id = $1";
        executarDB($query, [$hobby_id]);

        $query = "DELETE FROM metas WHERE hobby_id = $1";
        executarDB($query, [$hobby_id]);

        $query = "DELETE FROM hobbies WHERE id = $1 AND usuario_id = $2 AND categoria = $3";
        executarDB($query, [$hobby_id, $usuario_id, $categoria]);

        executarDB("COMMIT");
    } catch (Exception $e)
    {
        executarDB("ROLLBACK");
        throw $e;
    }
}

?>
