<?php

// $filtro: data_de, data_ate, texto (o que praticou ou observações), ordem e dir.
// Devolve só a página $pagina; total_linhas (COUNT(*) OVER()) é o total do filtro, em toda linha.
function registros_get($usuario_id, $hobby_id, $filtro, $pagina)
{
    $parametros = [$hobby_id, $usuario_id];
    $where = "";

    if(data_valida($filtro["data_de"] ?? ""))
        sql_filtro($where, $parametros, "s.data >= {v}::date", $filtro["data_de"]);

    if(data_valida($filtro["data_ate"] ?? ""))
        sql_filtro($where, $parametros, "s.data <= {v}::date", $filtro["data_ate"]);

    if(isset($filtro["texto"]))
        sql_filtro($where, $parametros, "(s.descricao_conteudo ILIKE {v} OR s.observacoes ILIKE {v})", sql_contem($filtro["texto"]));

    $ordem = match($filtro["ordem"] ?? "")
    {
        "data" => "s.data",
        "duracao" => "s.duracao_minutos",
        default => null,
    };

    $query = "SELECT s.id, s.data, s.duracao_minutos, s.descricao_conteudo, s.observacoes,
                     COUNT(*) OVER() AS total_linhas
              FROM sessoes_pratica s
              JOIN hobbies h ON h.id = s.hobby_id
              WHERE s.hobby_id = $1 AND h.usuario_id = $2$where
              ORDER BY " . sql_ordem($ordem, $filtro, "s.data DESC, s.id DESC") . sql_pagina($parametros, $pagina);

    return selectDB($query, $parametros);
}

// O INSERT ... SELECT só grava se o hobby for do usuário e da categoria certa.
function registros_cad($usuario_id, $hobby_id, $dados)
{
    $query = "INSERT INTO sessoes_pratica (hobby_id, data, duracao_minutos, descricao_conteudo, observacoes)
              SELECT id, $1::date, $2::integer, $3, $4
              FROM hobbies
              WHERE id = $5 AND usuario_id = $6 AND categoria = 'estudo_pratica'";

    $parametros = [$dados["data"], $dados["duracao"], $dados["descricao_conteudo"], $dados["observacoes"],
        $hobby_id, $usuario_id];

    executarDB($query, $parametros);
}

function registros_up($usuario_id, $registro_id, $dados)
{
    $query = "UPDATE sessoes_pratica s
              SET data = $1, duracao_minutos = $2, descricao_conteudo = $3, observacoes = $4
              FROM hobbies h
              WHERE s.id = $5 AND h.id = s.hobby_id AND h.usuario_id = $6";

    $parametros = [$dados["data"], $dados["duracao"], $dados["descricao_conteudo"], $dados["observacoes"],
        $registro_id, $usuario_id];

    executarDB($query, $parametros);
}

function registros_del($usuario_id, $registro_id)
{
    $query = "DELETE FROM sessoes_pratica s
              USING hobbies h
              WHERE s.id = $1 AND h.id = s.hobby_id AND h.usuario_id = $2";

    executarDB($query, [$registro_id, $usuario_id]);
}

// ===== Metas do MySkills =====

// Metas do hobby com o progresso do período atual de cada uma. $hoje vem do PHP, no fuso do
// usuário (o banco roda em UTC). O período: dia = hoje; semana = segunda a domingo
// (date_trunc('week')); mês = mês do calendário; única = da data de início até a data limite.
function metas_get($usuario_id, $hobby_id, $hoje)
{
    $query = "SELECT m.id, m.descricao, m.periodo, m.unidade, m.valor_alvo, m.data_inicio, m.data_fim,
                     m.concluida_em, m.ativa, COALESCE(p.minutos, 0) AS minutos, COALESCE(p.sessoes, 0) AS sessoes
              FROM metas m
              JOIN hobbies h ON h.id = m.hobby_id
              CROSS JOIN LATERAL (
                  SELECT CASE m.periodo
                             WHEN 'diaria' THEN $3::date
                             WHEN 'semanal' THEN date_trunc('week', $3::date)::date
                             WHEN 'mensal' THEN date_trunc('month', $3::date)::date
                             ELSE m.data_inicio
                         END AS inicio,
                         CASE m.periodo
                             WHEN 'diaria' THEN $3::date + 1
                             WHEN 'semanal' THEN date_trunc('week', $3::date)::date + 7
                             WHEN 'mensal' THEN (date_trunc('month', $3::date) + interval '1 month')::date
                             ELSE COALESCE(m.data_fim + 1, 'infinity'::date)
                         END AS fim
              ) j
              LEFT JOIN LATERAL (
                  SELECT SUM(s.duracao_minutos) AS minutos, COUNT(*) AS sessoes
                  FROM sessoes_pratica s
                  WHERE s.hobby_id = m.hobby_id
                    AND s.data >= GREATEST(j.inicio, m.data_inicio) AND s.data < j.fim
              ) p ON true
              WHERE m.hobby_id = $1 AND h.usuario_id = $2
              ORDER BY m.ativa DESC, m.criado_em, m.id";

    return selectDB($query, [$hobby_id, $usuario_id, $hoje]);
}

// O INSERT ... SELECT só grava se o hobby for do usuário e do MySkills.
function metas_cad($usuario_id, $hobby_id, $dados)
{
    $query = "INSERT INTO metas (hobby_id, descricao, periodo, unidade, valor_alvo, data_inicio, data_fim)
              SELECT id, $1, $2, $3, $4::integer, $5::date, $6::date
              FROM hobbies
              WHERE id = $7 AND usuario_id = $8 AND categoria = 'estudo_pratica'";

    $parametros = [$dados["descricao"], $dados["periodo"], $dados["unidade"], $dados["valor_alvo"],
        $dados["data_inicio"], $dados["data_fim"], $hobby_id, $usuario_id];

    executarDB($query, $parametros);
}

// Se a meta deixar de ser do tipo "concluir", a marca de concluída é apagada.
function metas_up($usuario_id, $hobby_id, $meta_id, $dados)
{
    $query = "UPDATE metas m
              SET descricao = $1, periodo = $2, unidade = $3, valor_alvo = $4, data_inicio = $5,
                  data_fim = $6, ativa = $7,
                  concluida_em = CASE WHEN $3 = 'itens' THEN m.concluida_em END
              FROM hobbies h
              WHERE m.id = $8 AND m.hobby_id = $9 AND h.id = m.hobby_id AND h.usuario_id = $10";

    $parametros = [$dados["descricao"], $dados["periodo"], $dados["unidade"], $dados["valor_alvo"],
        $dados["data_inicio"], $dados["data_fim"], $dados["ativa"], $meta_id, $hobby_id, $usuario_id];

    executarDB($query, $parametros);
}

function metas_del($usuario_id, $hobby_id, $meta_id)
{
    $query = "DELETE FROM metas m
              USING hobbies h
              WHERE m.id = $1 AND m.hobby_id = $2 AND h.id = m.hobby_id AND h.usuario_id = $3";

    executarDB($query, [$meta_id, $hobby_id, $usuario_id]);
}

// Marca (ou desmarca) uma meta do tipo "concluir". Metas de tempo e sessões não são afetadas.
function metas_concluir($usuario_id, $hobby_id, $meta_id, $concluida)
{
    $query = "UPDATE metas m
              SET concluida_em = CASE WHEN $4::boolean THEN now() END
              FROM hobbies h
              WHERE m.id = $1 AND m.hobby_id = $2 AND h.id = m.hobby_id AND h.usuario_id = $3
                AND m.unidade = 'itens'";

    executarDB($query, [$meta_id, $hobby_id, $usuario_id, $concluida]);
}

// ===== MyStats do MySkills =====
// Períodos chegam como $inicio (incluso) e $fim (excluso), no formato AAAA-MM-DD.

// Anos com alguma sessão, do mais recente para o mais antigo.
function myskills_stats_anos($usuario_id)
{
    $query = "SELECT DISTINCT EXTRACT(YEAR FROM s.data)::int AS ano
              FROM sessoes_pratica s
              JOIN hobbies h ON h.id = s.hobby_id
              WHERE h.usuario_id = $1
              ORDER BY ano DESC";

    return array_map("strval", array_column(selectDB($query, [$usuario_id]), "ano"));
}

// Sessões e tempo de cada hobby no período, e o dia da semana mais praticado
// (mode() devolve o valor mais frequente; ISODOW vai de 1 = segunda a 7 = domingo).
// O LEFT JOIN mantém os hobbies sem sessão no período.
function myskills_stats_resumo($usuario_id, $inicio, $fim)
{
    $query = "SELECT h.id, h.nome,
                     COUNT(s.id) AS sessoes,
                     COALESCE(SUM(s.duracao_minutos), 0) AS minutos,
                     mode() WITHIN GROUP (ORDER BY EXTRACT(ISODOW FROM s.data)::int) AS dia_semana
              FROM hobbies h
              LEFT JOIN sessoes_pratica s
                     ON s.hobby_id = h.id AND s.data >= $2::date AND s.data < $3::date
              WHERE h.usuario_id = $1 AND h.categoria = 'estudo_pratica'
              GROUP BY h.id
              ORDER BY h.nome";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

// Tempo de todos os hobbies do MySkills por mês. O generate_series cria uma linha para cada mês
// do período, e o LEFT JOIN faz os meses sem sessão aparecerem com zero.
function myskills_stats_meses($usuario_id, $inicio, $fim)
{
    $query = "SELECT m.mes::date AS mes, COALESCE(SUM(s.duracao_minutos), 0) AS minutos
              FROM generate_series($2::date, $3::date - interval '1 month', interval '1 month') AS m(mes)
              LEFT JOIN (sessoes_pratica s JOIN hobbies h ON h.id = s.hobby_id AND h.usuario_id = $1)
                     ON date_trunc('month', s.data) = m.mes
              GROUP BY m.mes
              ORDER BY m.mes";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

// Sequências de dias seguidos com prática, por hobby, considerando todo o histórico até hoje.
// Técnica "ilhas": numerando os dias praticados em ordem (ROW_NUMBER), dias seguidos têm
// data - número igual. Ex.: 10/03 - 1, 11/03 - 2 e 12/03 - 3 dão todos 09/03 -> mesma ilha.
// A sequência atual é a ilha que termina hoje ou ontem (ontem vale até o fim do dia de hoje).
function myskills_stats_sequencias($usuario_id, $hoje)
{
    $query = "WITH dias AS (
                  SELECT DISTINCT s.hobby_id, s.data
                  FROM sessoes_pratica s
                  JOIN hobbies h ON h.id = s.hobby_id
                  WHERE h.usuario_id = $1 AND h.categoria = 'estudo_pratica' AND s.data <= $2::date
              ),
              ilhas AS (
                  SELECT hobby_id, data,
                         data - ROW_NUMBER() OVER (PARTITION BY hobby_id ORDER BY data)::int AS grupo
                  FROM dias
              ),
              sequencias AS (
                  SELECT hobby_id, COUNT(*) AS dias, MIN(data) AS inicio, MAX(data) AS fim
                  FROM ilhas
                  GROUP BY hobby_id, grupo
              )
              SELECT hobby_id,
                     COALESCE(MAX(dias) FILTER (WHERE fim >= $2::date - 1), 0) AS atual,
                     COALESCE(bool_or(fim = $2::date), false) AS praticou_hoje,
                     MAX(dias) AS recorde,
                     (array_agg(inicio ORDER BY dias DESC, fim DESC))[1] AS recorde_inicio,
                     (array_agg(fim ORDER BY dias DESC, fim DESC))[1] AS recorde_fim
              FROM sequencias
              GROUP BY hobby_id";

    return selectDB($query, [$usuario_id, $hoje]);
}

// Maior pausa entre duas sessões de cada hobby no período. LAG traz a data do dia praticado
// anterior; DISTINCT ON fica com a maior diferença de cada hobby (a mais recente, no empate).
function myskills_stats_pausas($usuario_id, $inicio, $fim)
{
    $query = "WITH dias AS (
                  SELECT DISTINCT s.hobby_id, s.data
                  FROM sessoes_pratica s
                  JOIN hobbies h ON h.id = s.hobby_id
                  WHERE h.usuario_id = $1 AND s.data >= $2::date AND s.data < $3::date
              ),
              pausas AS (
                  SELECT hobby_id, data,
                         LAG(data) OVER (PARTITION BY hobby_id ORDER BY data) AS anterior
                  FROM dias
              )
              SELECT DISTINCT ON (hobby_id) hobby_id, anterior, data, data - anterior - 1 AS dias
              FROM pausas
              WHERE data - anterior > 1
              ORDER BY hobby_id, data - anterior DESC, data DESC";

    return selectDB($query, [$usuario_id, $inicio, $fim]);
}

?>
