// Campos de tempo (marcados com data-tempo): ao sair do campo, completa o formato HH:MM.
//   "0130" ou "130" -> "01:30"   (3 ou 4 dígitos: horas e minutos)
//   "1:5"           -> "01:05"   (já tem dois pontos: completa os zeros)
//   "45"            -> "00:45"   (1 ou 2 dígitos: minutos; "90" vira "01:30")
// Caracteres que não são números nem ":" geram um aviso na hora, e o formulário não envia.
// É só conforto: o PHP valida o HH:MM de novo.
(function () {
    var MSG_CARACTERE = "Use só números e dois pontos, no formato HH:MM, como 01:30.";
    // data-tempo-max muda o limite de horas (o alvo das metas aceita até 999).
    function maxHoras(campo) {
        return Number(campo.getAttribute("data-tempo-max")) || 99;
    }

    function msgInvalido(campo) {
        return "Tempo inválido. Use HH:MM, com minutos de 00 a 59, até " + maxHoras(campo) + ":59.";
    }

    function dois(numero) {
        return (numero < 10 ? "0" : "") + numero;
    }

    function aviso(campo) {
        var span = campo.nextElementSibling;

        if (!span || !span.classList.contains("aviso-tempo")) {
            span = document.createElement("span");
            span.className = "aviso-tempo";
            span.setAttribute("role", "alert");
            campo.insertAdjacentElement("afterend", span);
        }

        return span;
    }

    function marcar(campo, mensagem) {
        campo.setCustomValidity(mensagem);
        aviso(campo).textContent = mensagem;
    }

    // Devolve o texto em HH:MM, "" se vazio, ou null se não for um tempo válido.
    function normalizar(valor, limite) {
        var horas, minutos, partes;

        valor = valor.trim();

        if (valor === "")
            return "";

        if ((partes = valor.match(/^(\d{1,3}):(\d{1,2})$/))) {
            horas = Number(partes[1]);
            minutos = Number(partes[2]);
        } else if (/^\d{1,2}$/.test(valor)) {
            horas = Math.floor(Number(valor) / 60);
            minutos = Number(valor) % 60;
        } else if (/^\d{3,4}$/.test(valor)) {
            horas = Number(valor.slice(0, -2));
            minutos = Number(valor.slice(-2));
        } else {
            return null;
        }

        return minutos > 59 || horas > limite ? null : dois(horas) + ":" + dois(minutos);
    }

    function eCampoTempo(alvo) {
        return alvo instanceof HTMLInputElement && alvo.hasAttribute("data-tempo");
    }

    // Os eventos são escutados no documento, então valem também para as linhas
    // criadas depois pelo botão "+ Exercício".
    document.addEventListener("input", function (evento) {
        if (eCampoTempo(evento.target))
            marcar(evento.target, /[^\d:\s]/.test(evento.target.value) ? MSG_CARACTERE : "");
    });

    document.addEventListener("focusout", function (evento) {
        var campo = evento.target, formatado;

        if (!eCampoTempo(campo))
            return;

        if (/[^\d:\s]/.test(campo.value)) {
            marcar(campo, MSG_CARACTERE);
            return;
        }

        formatado = normalizar(campo.value, maxHoras(campo));

        if (formatado === null) {
            marcar(campo, msgInvalido(campo));
            return;
        }

        campo.value = formatado;
        marcar(campo, "");
    });
})();
