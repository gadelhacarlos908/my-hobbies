// Botão "+ Exercício": copia a última linha da tabela de exercícios, vazia, com o próximo índice
// nos nomes dos campos (exercicios[1][nome], exercicios[2][nome]...), para o PHP receber uma lista.
var botaoExercicio = document.getElementById("mais-exercicio");

if (botaoExercicio) {
    botaoExercicio.addEventListener("click", function () {
        var tabela = document.getElementById("exercicios");
        var linhas = tabela.querySelectorAll("tr");
        var nova = linhas[linhas.length - 1].cloneNode(true);
        var indice = linhas.length - 1;

        nova.querySelectorAll("input").forEach(function (campo) {
            campo.value = "";
            campo.setCustomValidity("");
            campo.name = campo.name.replace(/exercicios\[\d+\]/, "exercicios[" + indice + "]");
        });

        // A linha nova não herda avisos de tempo da linha copiada (public/js/tempo.js).
        nova.querySelectorAll(".aviso-tempo").forEach(function (span) {
            span.remove();
        });

        tabela.appendChild(nova);
        nova.querySelector("input").focus();
    });
}
