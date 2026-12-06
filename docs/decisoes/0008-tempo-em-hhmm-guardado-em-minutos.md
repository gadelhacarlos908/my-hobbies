# 0008. Digitar o tempo em HH:MM e guardá-lo em minutos

- Status: Aceita
- Data: 2026-12-05

## Contexto
Durações aparecem em vários lugares: treinos, tempo de exercício, sessões de prática e de consumo. Os primeiros formulários usavam dois campos (horas e minutos) ou só minutos, o que era incômodo de digitar e de ler. O campo `type="time"` do HTML representa hora do dia e vai só até 23:59.

## Decisão
- O banco guarda sempre **minutos inteiros** (colunas `duracao_minutos` e `valor_alvo` das metas de tempo).
- Os formulários usam um campo de texto em **HH:MM**, marcado com `data-tempo`, até 99:59 (999:59 no alvo das metas).
- O PHP converte com `hhmm_para_minutos()` e `minutos_para_hhmm()`; as listas mostram "1h30".
- O script `public/js/tempo.js` completa o formato ao sair do campo ("0130" vira "01:30"; "45" vira "00:45") e avisa sobre caracteres inválidos. O PHP valida de novo.

## Alternativas consideradas
- **`<input type="time">`:** é hora do dia, limitada a 23:59, e a aparência muda de navegador para navegador.
- **Dois campos (horas e minutos):** mais cliques e mais validação.
- **Guardar como `interval` no PostgreSQL:** é o tipo mais expressivo, mas complica somas e médias no PHP.

## Consequências
- Somas e médias são simples (`SUM(duracao_minutos)`).
- Toda tela com tempo precisa incluir `tempo.js` e usar as funções de conversão.
