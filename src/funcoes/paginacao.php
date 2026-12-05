<?php

// Paginação no servidor das listas principais (itens do MyFun, treinos do MyBody, sessões do MySkills).
// A página vai no endereço (&p=2). A consulta traz só a fatia da página com LIMIT e OFFSET, e
// COUNT(*) OVER() repete em cada linha o total de registros do filtro (calculado antes do LIMIT),
// então não é preciso uma segunda consulta para saber quantas páginas existem.
// Filtrar ou ordenar volta para a página 1: o formulário de filtro usa o endereço sem "p".

const POR_PAGINA = 20;

// Página pedida no endereço. Qualquer coisa que não seja um número de 1 em diante vira 1.
function pagina_atual()
{
    $pagina = filter_var($_GET["p"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 1000000]]);

    return $pagina ?: 1;
}

// Endereço da lista na página $pagina. A página 1 fica sem "p". $url já tem "?".
function pagina_url($url, $pagina)
{
    return $pagina > 1 ? "$url&p=$pagina" : $url;
}

// Acrescenta LIMIT e OFFSET como parâmetros ($n), no fim da consulta.
function sql_pagina(&$parametros, $pagina)
{
    $parametros[] = POR_PAGINA;
    $parametros[] = ($pagina - 1) * POR_PAGINA;
    $total = count($parametros);

    return " LIMIT $" . ($total - 1) . " OFFSET $" . $total;
}

// Busca a página atual com $buscar($pagina). Se ela passou do fim (por exemplo, o último registro
// da página foi excluído, ou o endereço pede a página 99), redireciona para a última que existe.
// Devolve as linhas e os dados da navegação.
function paginacao_buscar($buscar, $url)
{
    $pagina = pagina_atual();
    $linhas = $buscar($pagina);

    if(!$linhas && $pagina > 1)
    {
        $total = (int) ($buscar(1)[0]["total_linhas"] ?? 0);
        redirecionar(pagina_url($url, max(1, (int) ceil($total / POR_PAGINA))));
    }

    return [$linhas, paginacao_dados((int) ($linhas[0]["total_linhas"] ?? 0), $pagina, $url)];
}

// Dados da navegação. "numeros" tem a primeira página, a última e duas de cada lado da atual;
// um salto maior vira null (exibido como "…"). Um salto de uma página só mostra o número.
function paginacao_dados($total, $pagina, $url)
{
    $paginas = max(1, (int) ceil($total / POR_PAGINA));
    $numeros = [];
    $anterior = 0;

    for($n = 1; $n <= $paginas; $n++)
    {
        if($n !== 1 && $n !== $paginas && abs($n - $pagina) > 2)
            continue;

        if($n - $anterior === 2)
            $numeros[] = $n - 1;
        elseif($n - $anterior > 2)
            $numeros[] = null;

        $numeros[] = $n;
        $anterior = $n;
    }

    return [
        "total" => $total,
        "pagina" => $pagina,
        "paginas" => $paginas,
        "inicio" => $total ? ($pagina - 1) * POR_PAGINA + 1 : 0,
        "fim" => min($total, $pagina * POR_PAGINA),
        "numeros" => $numeros,
        "url" => $url,
    ];
}

// "57 sessão(ões)" ou, com mais de uma página, "Mostrando 21–40 de 57 sessão(ões)".
function paginacao_texto($paginacao, $rotulo)
{
    if($paginacao["paginas"] === 1)
        return $paginacao["total"] . " $rotulo";

    return "Mostrando " . $paginacao["inicio"] . "–" . $paginacao["fim"] . " de " . $paginacao["total"] . " $rotulo";
}

?>
