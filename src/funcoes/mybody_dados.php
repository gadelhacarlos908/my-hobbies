<?php

// Definições do MyBody: tipos de atividade e o formato das métricas de cada um.
// As métricas ficam no JSONB registros_atividade.metricas:
//   musculacao: {"exercicios": [{"nome", "series", "repeticoes", "carga_kg", "tempo_min"}]}
//   corrida, caminhada, ciclismo: {"distancia_km"}
//   natacao: {"distancia_m"}
//   luta: {"tipo_treino"}
//   todos: {"texto"} com as anotações livres

const TIPOS_ATIVIDADE = [
    "musculacao" => "Musculação",
    "corrida" => "Corrida",
    "caminhada" => "Caminhada",
    "ciclismo" => "Ciclismo",
    "natacao" => "Natação",
    "luta" => "Luta",
    "outro" => "Outro",
];

const ATIVIDADES_DISTANCIA_KM = ["corrida", "caminhada", "ciclismo"];

const TIPOS_TREINO_LUTA = [
    "fisico" => "Físico",
    "condicionamento" => "Condicionamento",
    "tecnico" => "Técnico",
    "sparring" => "Sparring",
];

function numero_br($numero, $casas = 1)
{
    return number_format((float) $numero, $casas, ",", ".");
}

// 60 vira "60 kg" e 12.5 vira "12,5 kg".
function kg_br($kg)
{
    return numero_br($kg, fmod((float) $kg, 1) ? 1 : 0) . " kg";
}

// Texto curto da coluna Métricas da lista, como "5,2 km · 5:46 min/km · leve".
function metricas_resumo($tipo, $metricas, $duracao_minutos)
{
    $partes = [];

    if($tipo === "musculacao")
    {
        foreach($metricas["exercicios"] ?? [] as $exercicio)
        {
            $texto = $exercicio["nome"];

            if(isset($exercicio["series"]) || isset($exercicio["repeticoes"]))
                $texto .= " " . ($exercicio["series"] ?? "?") . "x" . ($exercicio["repeticoes"] ?? "?");

            if(isset($exercicio["carga_kg"]))
                $texto .= " " . kg_br($exercicio["carga_kg"]);

            if(isset($exercicio["tempo_min"]))
                $texto .= " " . minutos_hm($exercicio["tempo_min"]);

            $partes[] = $texto;
        }
    }

    if(in_array($tipo, ATIVIDADES_DISTANCIA_KM, true) && isset($metricas["distancia_km"]))
    {
        $km = (float) $metricas["distancia_km"];
        $partes[] = numero_br($km, fmod($km, 1) ? 1 : 0) . " km";

        // Ritmo da corrida: minutos por km. Velocidade do ciclismo: km por hora.
        if($tipo === "corrida" && $duracao_minutos > 0)
        {
            $segundos = (int) round($duracao_minutos * 60 / $km);
            $partes[] = sprintf("%d:%02d min/km", intdiv($segundos, 60), $segundos % 60);
        }

        if($tipo === "ciclismo" && $duracao_minutos > 0)
            $partes[] = numero_br($km / ($duracao_minutos / 60)) . " km/h";
    }

    if($tipo === "natacao" && isset($metricas["distancia_m"]))
        $partes[] = number_format($metricas["distancia_m"], 0, ",", ".") . " m";

    if($tipo === "luta" && isset($metricas["tipo_treino"]))
        $partes[] = TIPOS_TREINO_LUTA[$metricas["tipo_treino"]] ?? $metricas["tipo_treino"];

    if(isset($metricas["texto"]))
        $partes[] = $metricas["texto"];

    return implode(" · ", $partes);
}

?>
