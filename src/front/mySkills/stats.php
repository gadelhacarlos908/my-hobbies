<p><a href="mySkills.php">Voltar ao MySkills</a></p>

<form method="post" action="<?= h($lista_url) ?>">
    <?= csrf_campo() ?>
    <input type="hidden" name="pagina" value="<?= h($menu) ?>">
    <label>Período
        <select name="filtro[periodo]">
            <option value="12m" <?= $periodo === "12m" ? "selected" : "" ?>>Últimos 12 meses</option>
            <?php foreach($anos as $ano): ?>
                <option value="<?= h($ano) ?>" <?= $periodo === $ano ? "selected" : "" ?>><?= h($ano) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Aplicar</button>
</form>

<h3>Resumo por hobby (<?= h($periodo_texto) ?>)</h3>
<table border="1" cellpadding="6">
    <tr><th>Hobby</th><th>Sessões</th><th>Tempo</th><th></th></tr>
    <?php foreach($hobbies as $hobby): ?>
        <tr>
            <td><?= h($hobby["nome"]) ?></td>
            <td><?= (int) $hobby["sessoes"] ?></td>
            <td><?= h(minutos_hm($hobby["total"]) ?: "0min") ?></td>
            <td class="celula-grafico"><span class="barra-grafico" style="width: <?= (int) $hobby["barra"] ?>%"></span></td>
        </tr>
    <?php endforeach; ?>
    <tr>
        <th>Total</th>
        <th><?= array_sum(array_map("intval", array_column($hobbies, "sessoes"))) ?></th>
        <th><?= h(minutos_hm(array_sum(array_column($hobbies, "total"))) ?: "0min") ?></th>
        <th></th>
    </tr>
</table>

<h3>Tempo de prática por mês (<?= h($periodo_texto) ?>)</h3>
<table border="1" cellpadding="6">
    <tr><th>Mês</th><th>Tempo</th><th></th></tr>
    <?php foreach($meses as $mes): ?>
        <tr>
            <td><?= h(mes_br($mes["mes"])) ?></td>
            <td><?= h(minutos_hm($mes["total"]) ?: "0min") ?></td>
            <td class="celula-grafico"><span class="barra-grafico" style="width: <?= (int) $mes["barra"] ?>%"></span></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php foreach($hobbies as $hobby): $seq = $hobby["sequencia"]; ?>
    <h3><?= h($hobby["nome"]) ?></h3>

    <?php if(!$seq): ?>
        <p>Nenhuma sessão registrada ainda.</p>
    <?php else: ?>
        <p>
            Sequência atual: <strong><?= (int) $seq["atual"] ?> dia(s)</strong>
            <?php if($seq["atual"] > 0 && $seq["praticou_hoje"] !== "t"): ?>
                <small>(pratique hoje para manter)</small>
            <?php endif; ?>
            · recorde: <?= (int) $seq["recorde"] ?> dia(s)
            (<?= h(data_br($seq["recorde_inicio"])) ?><?= $seq["recorde_inicio"] !== $seq["recorde_fim"] ? " a " . h(data_br($seq["recorde_fim"])) : "" ?>)
        </p>

        <?php if(!$hobby["sessoes"]): ?>
            <p>Nenhuma sessão no período.</p>
        <?php else: ?>
            <p>
                <?= (int) $hobby["sessoes"] ?> sessão(ões) · <?= h(minutos_hm($hobby["total"])) ?>
                · média de <?= h(minutos_hm($hobby["media"]) ?: "0min") ?> por sessão
                · dia mais praticado: <?= h($hobby["dia_semana"]) ?>
            </p>
            <p>
                Maior pausa:
                <?php if($hobby["pausa"]): ?>
                    <?= (int) $hobby["pausa"]["dias"] ?> dia(s) sem praticar, entre <?= h(data_br($hobby["pausa"]["anterior"])) ?>
                    e <?= h(data_br($hobby["pausa"]["data"])) ?>
                <?php else: ?>
                    nenhuma (sem intervalo entre os dias praticados no período)
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if($hobby["metas"]["ativas"]): ?>
        <p>Metas ativas atingidas agora: <?= (int) $hobby["metas"]["atingidas"] ?> de <?= (int) $hobby["metas"]["ativas"] ?></p>
    <?php endif; ?>
<?php endforeach; ?>

<p><small>Sequência: dias seguidos com pelo menos uma sessão, em todo o histórico. Se você praticou ontem, a sequência continua valendo até o fim do dia de hoje.</small></p>
