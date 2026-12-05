<p><a href="myBody.php">Voltar ao MyBody</a></p>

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
    <tr><th>Hobby</th><th>Tipo</th><th>Treinos</th><th>Tempo</th><th>Baixa</th><th>Moderada</th><th>Alta</th><th></th></tr>
    <?php foreach($hobbies as $hobby): ?>
        <tr>
            <td><?= h($hobby["nome"]) ?></td>
            <td><?= h($hobby["tipo_nome"]) ?></td>
            <td><?= (int) $hobby["treinos"] ?></td>
            <td><?= h(minutos_hm($hobby["minutos"])) ?></td>
            <td><?= (int) $hobby["baixa"] ?></td>
            <td><?= (int) $hobby["moderada"] ?></td>
            <td><?= (int) $hobby["alta"] ?></td>
            <td class="celula-grafico"><span class="barra-grafico" style="width: <?= (int) $hobby["barra"] ?>%"></span></td>
        </tr>
    <?php endforeach; ?>
    <tr>
        <th colspan="2">Total</th>
        <th><?= array_sum(array_map("intval", array_column($hobbies, "treinos"))) ?></th>
        <th><?= h(minutos_hm(array_sum(array_column($hobbies, "total")))) ?></th>
        <th colspan="4"></th>
    </tr>
</table>
<p>Baixa, Moderada e Alta contam os treinos com essa intensidade informada.</p>

<?php foreach($hobbies as $hobby): ?>
    <?php if(!$hobby["treinos"] || !in_array($hobby["tipo"], ["musculacao", "corrida", "caminhada", "ciclismo", "natacao", "luta"], true)) continue; ?>

    <h3><?= h($hobby["nome"]) ?> (<?= h($hobby["tipo_nome"]) ?>)</h3>

    <?php if($hobby["tipo"] === "musculacao"): ?>
        <?php if(!$hobby["cargas"]): ?>
            <p>Nenhum exercício com carga no período.</p>
        <?php else: ?>
            <p>Primeira e última: maior carga do exercício no primeiro e no último treino do período.</p>
            <table border="1" cellpadding="6">
                <tr><th>Exercício</th><th>Treinos</th><th>Primeira</th><th>Última</th><th>Máxima</th><th>Evolução</th></tr>
                <?php foreach($hobby["cargas"] as $carga): ?>
                    <?php $diferenca = (float) $carga["ultima"] - (float) $carga["primeira"]; ?>
                    <tr>
                        <td><?= h($carga["nome"]) ?></td>
                        <td><?= (int) $carga["treinos"] ?></td>
                        <td><?= h(kg_br($carga["primeira"])) ?></td>
                        <td><?= h(kg_br($carga["ultima"])) ?></td>
                        <td><?= h(kg_br($carga["maxima"])) ?></td>
                        <td><?= $diferenca > 0 ? "+" : "" ?><?= h(kg_br($diferenca)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    <?php elseif($hobby["tipo"] === "luta"): ?>
        <table border="1" cellpadding="6">
            <tr><th>Tipo de treino</th><th>Treinos</th><th>Tempo</th></tr>
            <?php foreach($hobby["luta"] as $linha): ?>
                <tr><td><?= h($linha["rotulo"]) ?></td><td><?= (int) $linha["treinos"] ?></td><td><?= h(minutos_hm($linha["minutos"])) ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php elseif($hobby["distancia"]): ?>
        <p>
            Distância total: <strong><?= h($hobby["distancia"]["total"]) ?></strong>
            · maior distância: <?= h($hobby["distancia"]["maior"]) ?>
            <?php if($hobby["distancia"]["media"]): ?> · <?= h($hobby["distancia"]["media"]) ?><?php endif; ?>
        </p>
    <?php else: ?>
        <p>Nenhum treino com distância no período.</p>
    <?php endif; ?>
<?php endforeach; ?>
