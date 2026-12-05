<?php

// $filtro: data_de, data_ate, intensidade, tipo_treino (luta), texto (anotações, observações ou
// nome de exercício), ordem e dir. As métricas voltam como o JSON inteiro, em texto.
// Devolve só a página $pagina; total_linhas (COUNT(*) OVER()) é o total do filtro, em toda linha.
function registros_get($usuario_id, $hobby_id, $filtro, $pagina)
{
    $parametros = [$hobby_id, $usuario_id];
    $where = "";

    if(data_valida($filtro["data_de"] ?? ""))
        sql_filtro($where, $parametros, "r.data >= {v}::date", $filtro["data_de"]);

    if(data_valida($filtro["data_ate"] ?? ""))
        sql_filtro($where, $parametros, "r.data <= {v}::date", $filtro["data_ate"]);

    if(in_array($filtro["intensidade"] ?? "", ["baixa", "moderada", "alta"], true))
        sql_filtro($where, $parametros, "r.intensidade = {v}", $filtro["intensidade"]);

    if(isset($filtro["tipo_treino"]))
        sql_filtro($where, $parametros, "r.metricas->>'tipo_treino' = {v}", $filtro["tipo_treino"]);

    // jsonb_array_elements abre a lista de exercícios em linhas, para buscar pelo nome de cada um.
    if(isset($filtro["texto"]))
        sql_filtro($where, $parametros, "(r.metricas->>'texto' ILIKE {v} OR r.observacoes ILIKE {v}
            OR EXISTS (SELECT 1 FROM jsonb_array_elements(COALESCE(r.metricas->'exercicios', '[]'::jsonb)) e
                       WHERE e->>'nome' ILIKE {v}))", sql_contem($filtro["texto"]));

    $ordem = match($filtro["ordem"] ?? "")
    {
        "data" => "r.data",
        "duracao" => "r.duracao_minutos",
        "intensidade" => "CASE r.intensidade WHEN 'baixa' THEN 1 WHEN 'moderada' THEN 2 WHEN 'alta' THEN 3 END",
        default => null,
    };

    $query = "SELECT r.id, r.data, r.duracao_minutos, r.intensidade, r.observacoes, r.metricas,
                     COUNT(*) OVER() AS total_linhas
              FROM registros_atividade r
              JOIN hobbies h ON h.id = r.hobby_id
              WHERE r.hobby_id = $1 AND h.usuario_id = $2$where
              ORDER BY " . sql_ordem($ordem, $filtro, "r.data DESC, r.id DESC") . sql_pagina($parametros, $pagina);

    return selectDB($query, $parametros);
}

// O INSERT ... SELECT só grava se o hobby for do usuário e da categoria certa.
// $dados["metricas"] é o JSON completo, já validado e montado no fluxo (src/funcoes/mybody_dados.php).
function registros_cad($usuario_id, $hobby_id, $dados)
{
    $query = "INSERT INTO registros_atividade (hobby_id, data, duracao_minutos, intensidade, observacoes, metricas)
              SELECT id, $1::date, $2::integer, $3, $4, $5::jsonb
              FROM hobbies
              WHERE id = $6 AND usuario_id = $7 AND categoria = 'atividade_fisica'";

    $parametros = [$dados["data"], $dados["duracao"], $dados["intensidade"], $dados["observacoes"], $dados["metricas"],
        $hobby_id, $usuario_id];

    executarDB($query, $parametros);
}

function registros_up($usuario_id, $registro_id, $dados)
{
    $query = "UPDATE registros_atividade r
              SET data = $1, duracao_minutos = $2, intensidade = $3, observacoes = $4, metricas = $5::jsonb
              FROM hobbies h
              WHERE r.id = $6 AND h.id = r.hobby_id AND h.usuario_id = $7";

    $parametros = [$dados["data"], $dados["duracao"], $dados["intensidade"], $dados["observacoes"], $dados["metricas"],
        $registro_id, $usuario_id];

    executarDB($query, $parametros);
}

function registros_del($usuario_id, $registro_id)
{
    $query = "DELETE FROM registros_atividade r
              USING hobbies h
              WHERE r.id = $1 AND h.id = r.hobby_id AND h.usuario_id = $2";

    executarDB($query, [$registro_id, $usuario_id]);
}

// ===== MyStats do MyBody =====
// Períodos chegam como $inicio (incluso) e $fim (excluso), no formato AAAA-MM-DD.
// As consultas devolvem uma linha por hobby (ou por hobby e item), indexada pelo fluxo.

// Anos com algum treino, do mais recente para o mais antigo.
function mybody_stats_anos($usuario_id)
{
    $query = "SELECT DISTINCT EXTRACT(YEAR FROM r.data)::int AS ano
              FROM registros_atividade r
              JOIN hobbies h ON h.id = r.hobby_id
              WHERE h.usuario_id = $1
              ORDER BY ano DESC";

    return array_map("strval", array_column(selectDB($query, [$usuario_id]), "ano"));
}

// Treinos, tempo e intensidade de cada hobby no período. O LEFT JOIN mantém hobbies sem treino,
// e o FILTER conta cada intensidade na mesma consulta.
function mybody_stats_resumo($usuario_id, $inicio, $fim)
{
    $query = "SELECT h.id, h.nome, h.tipo_atividade,
                     COUNT(r.id) AS treinos,
                     COALESCE(SUM(r.duracao_minutos), 0) AS minutos,
                     COUNT(r.id) FILTER (WHERE r.intensidade = 'baixa') AS baixa,
                     COUNT(r.id) FILTER (WHERE r.intensidade = 'moderada') AS moderada,
                     COUNT(r.id) FILTER (WHERE r.intensidade = 'alta') AS alta
              FROM hobbies h
              LEFT JOIN registros_atividade r
                     ON r.hobby_id = h.id AND r.data >= $2::date AND r.data < $3::date
              WHERE h.usuario_id = $1 AND h.categoria = 'atividade_fisica'
              GROUP BY h.id
              ORDER BY h.nome";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

// Distâncias por hobby. "metricas ? 'distancia_km'" confere se a chave existe no JSON:
// só os treinos com distância entram no tempo usado para o ritmo e a velocidade médios.
function mybody_stats_distancias($usuario_id, $inicio, $fim)
{
    $query = "SELECT r.hobby_id,
                     SUM((r.metricas->>'distancia_km')::numeric) AS km,
                     MAX((r.metricas->>'distancia_km')::numeric) AS km_max,
                     SUM(r.duracao_minutos) FILTER (WHERE r.metricas ? 'distancia_km') AS minutos_km,
                     SUM((r.metricas->>'distancia_m')::integer) AS metros,
                     MAX((r.metricas->>'distancia_m')::integer) AS metros_max
              FROM registros_atividade r
              JOIN hobbies h ON h.id = r.hobby_id
              WHERE h.usuario_id = $1 AND r.data >= $2::date AND r.data < $3::date
              GROUP BY r.hobby_id";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

// Treinos de luta por tipo de treino (físico, condicionamento, técnico, sparring).
function mybody_stats_luta($usuario_id, $inicio, $fim)
{
    $query = "SELECT r.hobby_id, r.metricas->>'tipo_treino' AS tipo_treino,
                     COUNT(*) AS treinos, SUM(r.duracao_minutos) AS minutos
              FROM registros_atividade r
              JOIN hobbies h ON h.id = r.hobby_id
              WHERE h.usuario_id = $1 AND h.tipo_atividade = 'luta'
                AND r.data >= $2::date AND r.data < $3::date
              GROUP BY r.hobby_id, r.metricas->>'tipo_treino'";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

// Evolução de carga por exercício. jsonb_array_elements abre os exercícios de cada treino em linhas;
// nomes iguais se juntam sem diferenciar maiúsculas, e o nome exibido é a grafia mais usada (mode).
// "primeira" e "ultima" são a maior carga do primeiro e do último treino do período em que o
// exercício aparece.
function mybody_stats_cargas($usuario_id, $inicio, $fim)
{
    $query = "WITH exercicios AS (
                  SELECT r.hobby_id, r.id AS registro_id, r.data,
                         lower(trim(e->>'nome')) AS chave, trim(e->>'nome') AS nome,
                         (e->>'carga_kg')::numeric AS carga
                  FROM registros_atividade r
                  JOIN hobbies h ON h.id = r.hobby_id
                  CROSS JOIN LATERAL jsonb_array_elements(COALESCE(r.metricas->'exercicios', '[]'::jsonb)) e
                  WHERE h.usuario_id = $1 AND r.data >= $2::date AND r.data < $3::date
                    AND e ? 'carga_kg'
              ),
              por_treino AS (
                  SELECT hobby_id, registro_id, data, chave, MAX(carga) AS carga
                  FROM exercicios
                  GROUP BY hobby_id, registro_id, data, chave
              )
              SELECT p.hobby_id, COUNT(*) AS treinos,
                     (SELECT mode() WITHIN GROUP (ORDER BY x.nome)
                      FROM exercicios x
                      WHERE x.hobby_id = p.hobby_id AND x.chave = p.chave) AS nome,
                     (array_agg(p.carga ORDER BY p.data, p.registro_id))[1] AS primeira,
                     (array_agg(p.carga ORDER BY p.data DESC, p.registro_id DESC))[1] AS ultima,
                     MAX(p.carga) AS maxima
              FROM por_treino p
              GROUP BY p.hobby_id, p.chave
              ORDER BY p.hobby_id, p.chave";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

?>
