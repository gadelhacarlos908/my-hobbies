<p><a href="mySkills.php">Voltar aos hobbies</a></p>

<?php $mf = $meta_form ?? []; $tipo_form = $mf["tipo"] ?? "tempo"; ?>
<h2>Metas</h2>
<div class="barra-acoes">
    <details <?= $meta_form ? "open" : "" ?>>
        <summary><?= !empty($mf["id"]) ? "Editar meta" : "+ Nova Meta" ?></summary>
        <form method="post" action="<?= h($voltar) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="<?= !empty($mf["id"]) ? "meta_up" : "meta_cad" ?>">
            <input type="hidden" name="meta_id" value="<?= (int) ($mf["id"] ?? 0) ?>">
            <p><label>Meta <input type="text" name="descricao" required maxlength="200" size="40"
                                  placeholder="Ex.: Praticar 5 horas por semana" value="<?= h($mf["descricao"] ?? "") ?>"></label></p>
            <p>
                <label>Tipo
                    <select name="tipo" data-meta-tipo>
                        <?php foreach(METAS_TIPOS as $valor => $rotulo): ?>
                            <option value="<?= h($valor) ?>" <?= $tipo_form === $valor ? "selected" : "" ?>><?= h($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </p>
            <p data-meta="tempo sessoes">
                <label>Período
                    <select name="periodo">
                        <?php foreach(METAS_PERIODOS as $valor => $rotulo): ?>
                            <option value="<?= h($valor) ?>" <?= ($mf["periodo"] ?? "semanal") === $valor ? "selected" : "" ?>><?= h($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </p>
            <p data-meta="tempo">
                <label>Tempo (HH:MM)
                    <input type="text" name="valor_tempo" data-tempo data-tempo-max="999" size="6" inputmode="numeric"
                           pattern="\d{1,3}:[0-5]\d" placeholder="05:00" title="Formato HH:MM, como 05:00 (até 999:59)"
                           value="<?= h($mf["valor_tempo"] ?? "") ?>">
                </label>
            </p>
            <p data-meta="sessoes">
                <label>Sessões <input type="number" name="valor_sessoes" min="1" max="999" value="<?= h($mf["valor_sessoes"] ?? "") ?>"></label>
            </p>
            <p><label>Início <input type="date" name="data_inicio" required value="<?= h($mf["data_inicio"] ?? date("Y-m-d")) ?>"></label></p>
            <p><label>Data limite (opcional) <input type="date" name="data_fim" value="<?= h($mf["data_fim"] ?? "") ?>"></label></p>
            <?php if(!empty($mf["id"])): ?>
                <p><label><input type="checkbox" name="ativa" value="1" <?= !empty($mf["ativa"]) ? "checked" : "" ?>> Meta ativa</label></p>
            <?php endif; ?>
            <button type="submit">Salvar</button>
            <?php if($meta_form): ?>
                <a href="<?= h($voltar) ?>">Cancelar</a>
            <?php endif; ?>
        </form>
    </details>
</div>

<?php if(!$metas): ?>
    <p>Nenhuma meta ainda. Exemplos: "5 horas por semana", "3 sessões por semana", "100 horas em 2026" ou "Terminar o curso".</p>
<?php else: ?>
    <table border="1" cellpadding="6">
        <tr><th>Meta</th><th>Período</th><th>Progresso</th><th>Ações</th></tr>
        <?php foreach($metas as $meta): $p = $meta["progresso"]; ?>
            <tr class="<?= $meta["ativa"] === "t" ? "" : "meta-inativa" ?>">
                <td>
                    <?= h($meta["descricao"]) ?>
                    <?php if($meta["ativa"] !== "t"): ?><small>(pausada)</small><?php endif; ?>
                </td>
                <td><?= h($meta["tipo"] === "concluir" ? "Uma vez" : METAS_PERIODOS[$meta["periodo"]]) ?><br><small><?= h($p["janela"]) ?></small></td>
                <td class="celula-grafico">
                    <span class="barra-progresso"><span class="<?= $p["atingida"] ? "atingida" : "" ?>" style="width: <?= (int) $p["pct"] ?>%"></span></span>
                    <br><?= h($p["texto"]) ?><?= $p["atingida"] && $meta["tipo"] !== "concluir" ? " ✔" : "" ?>
                </td>
                <td>
                    <?php if($meta["tipo"] === "concluir"): ?>
                        <form method="post" action="<?= h($voltar) ?>" style="display:inline">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="acao" value="meta_concluir">
                            <input type="hidden" name="meta_id" value="<?= (int) $meta["id"] ?>">
                            <input type="hidden" name="concluida" value="<?= $p["atingida"] ? "0" : "1" ?>">
                            <button type="submit"><?= $p["atingida"] ? "Reabrir" : "Concluir" ?></button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= h($voltar) ?>&editar_meta=<?= (int) $meta["id"] ?>">Editar</a>
                    <form method="post" action="<?= h($voltar) ?>" style="display:inline"
                          onsubmit="return confirm('Excluir esta meta?')">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="meta_del">
                        <input type="hidden" name="meta_id" value="<?= (int) $meta["id"] ?>">
                        <button type="submit">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Sessões de prática</h2>
<div class="barra-acoes">
    <details name="barra-acoes">
        <summary><?= h(filtros_rotulo($filtro)) ?></summary>
        <form id="filtros" method="post" action="<?= h($lista_url) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="pagina" value="<?= h($menu) ?>">
            <label>De <input type="date" name="filtro[data_de]" value="<?= h($filtro["data_de"] ?? "") ?>"></label>
            <label>Até <input type="date" name="filtro[data_ate]" value="<?= h($filtro["data_ate"] ?? "") ?>"></label>
            <label>O que praticou ou observações contêm <input type="text" name="filtro[texto]" value="<?= h($filtro["texto"] ?? "") ?>"></label>
            <button type="submit">Aplicar</button>
            <button type="submit" name="acao" value="filtro_limpar" formnovalidate>Limpar</button>
        </form>
    </details>

    <details name="barra-acoes" <?= $form_aberto ? "open" : "" ?>>
        <summary><?= $editar ? "Editar sessão" : "+ Nova Sessão" ?></summary>
        <form method="post" action="<?= h($voltar) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="<?= $editar ? "registro_up" : "registro_cad" ?>">
            <input type="hidden" name="registro_id" value="<?= (int) ($editar["id"] ?? 0) ?>">
            <p><label>Data <input type="date" name="data" required value="<?= h($editar["data"] ?? date("Y-m-d")) ?>"></label></p>
            <p>
                <label>Duração (HH:MM)
                    <input type="text" name="duracao" data-tempo required size="5" inputmode="numeric" pattern="\d{1,2}:[0-5]\d"
                           placeholder="01:30" title="Formato HH:MM, como 01:30" value="<?= h(minutos_para_hhmm($editar["duracao_minutos"] ?? null)) ?>">
                </label>
            </p>
            <p><label>O que praticou <input type="text" name="descricao_conteudo" value="<?= h($editar["descricao_conteudo"] ?? "") ?>"></label></p>
            <p><label>Observações <input type="text" name="observacoes" value="<?= h($editar["observacoes"] ?? "") ?>"></label></p>
            <button type="submit">Salvar</button>
            <?php if($editar): ?>
                <a href="<?= h($voltar) ?>">Cancelar</a>
            <?php endif; ?>
        </form>
    </details>
</div>

<p><?= h(paginacao_texto($paginacao, "sessão(ões)")) ?></p>
<table border="1" cellpadding="6">
    <tr>
        <th><button type="submit" form="filtros" name="filtro[ordem]" value="data">Data<?= ordem_seta("data", $filtro) ?></button></th>
        <th><button type="submit" form="filtros" name="filtro[ordem]" value="duracao">Duração<?= ordem_seta("duracao", $filtro) ?></button></th>
        <th>O que praticou</th><th>Observações</th><th>Ações</th>
    </tr>
    <?php foreach($registros as $registro): ?>
        <tr>
            <td><?= h(data_br($registro["data"])) ?></td>
            <td><?= (int) $registro["duracao_minutos"] ?> min</td>
            <td><?= h($registro["descricao_conteudo"]) ?></td>
            <td><?= h($registro["observacoes"]) ?></td>
            <td>
                <a href="<?= h($voltar) ?>&editar=<?= (int) $registro["id"] ?>">Editar</a>
                <form method="post" action="<?= h($voltar) ?>" style="display:inline"
                      onsubmit="return confirm('Excluir esta sessão?')">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="registro_del">
                    <input type="hidden" name="registro_id" value="<?= (int) $registro["id"] ?>">
                    <button type="submit">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require __DIR__ . "/../layout/paginacao.php"; ?>
