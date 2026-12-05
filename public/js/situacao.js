// Mostra os campos marcados com data-encerrado (review e data de conclusão) só quando a
// situação é Concluído ou Abandonado. Campos escondidos são desativados e não são enviados.
// É só conforto: o PHP descarta esses campos nas outras situações.
document.querySelectorAll('select[name="status"]').forEach(function (situacao) {
    var campos = situacao.form.querySelectorAll("[data-encerrado]");

    function atualizar() {
        var encerrado = situacao.value === "concluido" || situacao.value === "abandonado";

        campos.forEach(function (campo) {
            campo.hidden = !encerrado;
            campo.querySelectorAll("input, textarea").forEach(function (entrada) {
                entrada.disabled = !encerrado;
            });
        });
    }

    situacao.addEventListener("change", atualizar);
    atualizar();
});
