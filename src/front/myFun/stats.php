<p><a href="myFun.php">Voltar ao MyFun</a></p>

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

<h3>Itens por situação</h3>
<table border="1" cellpadding="6">
    <tr><th>Situação</th><th>Itens</th></tr>
    <?php foreach($status as $valor => $rotulo): ?>
        <tr><td><?= h($rotulo) ?></td><td><?= (int) ($por_situacao[$valor] ?? 0) ?></td></tr>
    <?php endforeach; ?>
    <tr><th>Total</th><th><?= array_sum(array_map("intval", $por_situacao)) ?></th></tr>
</table>

<h3>Média das notas por categoria</h3>
<p>Usa a última nota de cada item.</p>
<table border="1" cellpadding="6">
    <tr><th>Categoria</th><th>Itens avaliados</th><th>Média</th></tr>
    <?php foreach($secoes as $secao): ?>
        <?php $media = $medias[$secao["nome"]] ?? null; ?>
        <tr>
            <td><?= h($secao["nome"]) ?></td>
            <td><?= (int) ($media["avaliados"] ?? 0) ?></td>
            <td><?= h($media["media"] ?? "") ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h3>Concluídos por categoria (<?= h($periodo_texto) ?>)</h3>
<p>Cada conclusão do período conta, inclusive releituras.</p>
<table border="1" cellpadding="6">
    <tr><th>Categoria</th><th>Concluídos</th><th></th></tr>
    <?php foreach($concluidos as $linha): ?>
        <tr>
            <td><?= h($linha["categoria"]) ?></td>
            <td><?= (int) $linha["total"] ?></td>
            <td class="celula-grafico"><span class="barra-grafico" style="width: <?= (int) $linha["barra"] ?>%"></span></td>
        </tr>
    <?php endforeach; ?>
    <tr><th>Total</th><th><?= array_sum(array_map("intval", array_column($concluidos, "total"))) ?></th><th></th></tr>
</table>

<h3>Horas por categoria (<?= h($periodo_texto) ?>)</h3>
<p>Soma das sessões registradas no Atualizar de cada item.</p>
<table border="1" cellpadding="6">
    <tr><th>Categoria</th><th>Tempo</th><th></th></tr>
    <?php foreach($minutos as $linha): ?>
        <tr>
            <td><?= h($linha["categoria"]) ?></td>
            <td><?= h(minutos_hm($linha["total"])) ?></td>
            <td class="celula-grafico"><span class="barra-grafico" style="width: <?= (int) $linha["barra"] ?>%"></span></td>
        </tr>
    <?php endforeach; ?>
    <tr><th>Total</th><th><?= h(minutos_hm(array_sum(array_map("intval", array_column($minutos, "total"))))) ?></th><th></th></tr>
</table>
