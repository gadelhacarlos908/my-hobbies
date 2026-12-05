// Formulário de meta: mostra só os campos do tipo escolhido (marcados com data-meta).
//   Tempo    -> período e tempo em HH:MM
//   Sessões  -> período e número de sessões
//   Concluir -> nenhum dos dois (é uma vez só, marcada à mão)
// Campos escondidos ficam desativados (não são enviados) e os visíveis ficam obrigatórios.
// É só conforto: o PHP valida tudo de novo.
document.querySelectorAll("select[data-meta-tipo]").forEach(function (tipo) {
    var blocos = tipo.form.querySelectorAll("[data-meta]");

    function atualizar() {
        blocos.forEach(function (bloco) {
            var visivel = bloco.getAttribute("data-meta").split(" ").indexOf(tipo.value) !== -1;

            bloco.hidden = !visivel;
            bloco.querySelectorAll("input, select").forEach(function (campo) {
                campo.disabled = !visivel;

                if (campo.tagName === "INPUT")
                    campo.required = visivel;
            });
        });
    }

    tipo.addEventListener("change", atualizar);
    atualizar();
});
