<?php

// Funções comuns ao MyStats de cada módulo (MyFun, MyBody e MySkills).

// Opções do seletor de período: os anos com atividade, sempre incluindo o ano atual.
function stats_anos($anos)
{
    $ano_atual = date("Y");

    if(!in_array($ano_atual, $anos, true))
        array_unshift($anos, $ano_atual);

    return $anos;
}

// "12m" são os últimos 12 meses, contando o atual. Um ano ("2025") vai de janeiro a dezembro.
// Valores fora das opções voltam para "12m".
// Devolve o período validado, o início (incluso), o fim (excluso) e o texto do período.
function stats_periodo($periodo, $anos)
{
    if($periodo !== "12m" && !in_array($periodo, $anos, true))
        $periodo = "12m";

    if($periodo === "12m")
        return [$periodo, date("Y-m-01", strtotime("first day of -11 months")), date("Y-m-01", strtotime("first day of +1 month")), "últimos 12 meses"];

    return [$periodo, "$periodo-01-01", ((int) $periodo + 1) . "-01-01", $periodo];
}

// "2026-03-01" vira "mar/26", para os rótulos dos meses.
function mes_br($data)
{
    $meses = ["jan", "fev", "mar", "abr", "mai", "jun", "jul", "ago", "set", "out", "nov", "dez"];
    $tempo = strtotime($data);

    return $meses[(int) date("n", $tempo) - 1] . "/" . date("y", $tempo);
}

// Acrescenta a cada linha a largura da barra, em %, em relação ao maior valor da lista.
function com_barras($linhas)
{
    $maior = max(array_map("intval", array_column($linhas, "total")) ?: [0]);

    foreach($linhas as &$linha)
        $linha["barra"] = $maior ? (int) round($linha["total"] * 100 / $maior) : 0;

    return $linhas;
}

?>
