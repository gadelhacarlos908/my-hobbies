<?php

// Definições do MyFun: categorias, situações e as situações que encerram um item.

// Categorias fixas do MyFun. Cada uma é um hobby criado no primeiro cadastro.
const SECOES = [
    "games" => ["nome" => "Games", "tipos" => ["jogo" => "Jogo"]],
    "filmes" => ["nome" => "Filmes", "tipos" => ["filme" => "Filme"]],
    "livros" => ["nome" => "Livros", "tipos" => ["livro" => "Livro"]],
    "mangas_hqs" => ["nome" => "Mangás/HQs", "tipos" => ["manga_hq" => "Mangá/HQ"]],
    "series" => ["nome" => "Séries", "tipos" => ["serie" => "Série", "anime" => "Anime"]],
    "musicas" => ["nome" => "Músicas", "tipos" => ["musica" => "Música"]],
];

const STATUS = [
    "quero" => "Quero",
    "em_andamento" => "Em andamento",
    "concluido" => "Concluído",
    "abandonado" => "Abandonado",
];

const SITUACOES_ENCERRADAS = ["concluido", "abandonado"];

?>
