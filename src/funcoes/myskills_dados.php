<?php

// Definições das metas do MySkills e o texto do progresso de cada uma.
// Tipos de meta e como ficam na tabela metas:
//   tempo    -> unidade "minutos", valor_alvo em minutos (digitado em HH:MM)
//   sessoes  -> unidade "sessoes", valor_alvo = número de sessões
//   concluir -> unidade "itens", periodo "unica", valor_alvo 1; concluída à mão (concluida_em)

const METAS_TIPOS = [
    "tempo" => "Tempo de prática",
    "sessoes" => "Número de sessões",
    "concluir" => "Concluir algo",
];

const METAS_UNIDADES = ["tempo" => "minutos", "sessoes" => "sessoes", "concluir" => "itens"];

const METAS_PERIODOS = [
    "diaria" => "Por dia",
    "semanal" => "Por semana",
    "mensal" => "Por mês",
    "unica" => "Uma vez",
];

// Dias da semana no padrão ISO do PostgreSQL (EXTRACT(ISODOW)): 1 = segunda ... 7 = domingo.
const DIAS_SEMANA = [1 => "segunda", 2 => "terça", 3 => "quarta", 4 => "quinta", 5 => "sexta", 6 => "sábado", 7 => "domingo"];

// Tipo da meta a partir da unidade gravada no banco.
function metas_tipo($meta)
{
    return array_search($meta["unidade"], METAS_UNIDADES, true) ?: "tempo";
}

// Progresso de uma meta: textos e porcentagem (0 a 100) para a barra.
// "atual" vem da consulta: minutos ou sessões do período atual da meta.
function metas_progresso($meta, $hoje)
{
    $tipo = metas_tipo($meta);
    $encerrada = $meta["data_fim"] !== null && $meta["data_fim"] < $hoje && $meta["periodo"] !== "unica";

    if($tipo === "concluir")
    {
        $concluida = $meta["concluida_em"] !== null;

        return [
            "texto" => $concluida ? "Concluída em " . data_br($meta["concluida_em"]) : "Pendente",
            "pct" => $concluida ? 100 : 0,
            "atingida" => $concluida,
            "janela" => $meta["data_fim"] ? "Prazo: " . data_br($meta["data_fim"]) : "Sem prazo",
            "encerrada" => false,
        ];
    }

    $alvo = (int) $meta["valor_alvo"];
    $atual = (int) ($tipo === "tempo" ? $meta["minutos"] : $meta["sessoes"]);
    $formatar = fn($valor) => $tipo === "tempo" ? (minutos_hm($valor) ?: "0min") : $valor . " sessão(ões)";

    $janela = match($meta["periodo"])
    {
        "diaria" => "Hoje",
        "semanal" => "Esta semana",
        "mensal" => "Este mês",
        "unica" => "De " . data_br($meta["data_inicio"]) . ($meta["data_fim"] ? " a " . data_br($meta["data_fim"]) : " em diante"),
    };

    return [
        "texto" => $formatar($atual) . " de " . $formatar($alvo),
        "pct" => (int) min(100, round($atual * 100 / $alvo)),
        "atingida" => $atual >= $alvo,
        "janela" => $encerrada ? "Encerrada em " . data_br($meta["data_fim"]) : $janela,
        "encerrada" => $encerrada,
    ];
}

?>
