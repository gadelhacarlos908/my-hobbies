<p><a href="myBody.php">Voltar aos hobbies</a></p>

<h2>Registros</h2>
<p>Tipo de atividade: <?= h($tipo_nome) ?></p>
<div class="barra-acoes">
    <details name="barra-acoes">
        <summary><?= h(filtros_rotulo($filtro)) ?></summary>
        <form id="filtros" method="post" action="<?= h($lista_url) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="pagina" value="<?= h($menu) ?>">
            <label>De <input type="date" name="filtro[data_de]" value="<?= h($filtro["data_de"] ?? "") ?>"></label>
            <label>Até <input type="date" name="filtro[data_ate]" value="<?= h($filtro["data_ate"] ?? "") ?>"></label>
            <label>Intensidade
                <select name="filtro[intensidade]">
                    <option value="">Todas</option>
                    <?php foreach($intensidades as $opcao): ?>
                        <option value="<?= $opcao ?>" <?= ($filtro["intensidade"] ?? "") === $opcao ? "selected" : "" ?>><?= $opcao ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if($tipo === "luta"): ?>
                <label>Tipo de treino
                    <select name="filtro[tipo_treino]">
                        <option value="">Todos</option>
                        <?php foreach($tipos_luta as $valor => $rotulo): ?>
                            <option value="<?= $valor ?>" <?= ($filtro["tipo_treino"] ?? "") === $valor ? "selected" : "" ?>><?= h($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <label><?= $tipo === "musculacao" ? "Exercício, anotações ou observações contêm" : "Anotações ou observações contêm" ?>
                <input type="text" name="filtro[texto]" value="<?= h($filtro["texto"] ?? "") ?>">
            </label>
            <button type="submit">Aplicar</button>
            <button type="submit" name="acao" value="filtro_limpar" formnovalidate>Limpar</button>
        </form>
    </details>

    <details name="barra-acoes" <?= $form_aberto ? "open" : "" ?>>
        <summary><?= $editar ? "Editar registro" : "+ Novo Registro" ?></summary>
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
            <p>
                <label>Intensidade
                    <select name="intensidade">
                        <option value="">Não informar</option>
                        <?php foreach($intensidades as $opcao): ?>
                            <option value="<?= $opcao ?>" <?= ($editar["intensidade"] ?? "") === $opcao ? "selected" : "" ?>><?= $opcao ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </p>
            <?php $metricas = $editar["metricas"] ?? []; ?>
            <?php if($tipo === "musculacao"): ?>
                <fieldset>
                    <legend>Exercícios</legend>
                    <table id="exercicios">
                        <tr><th>Exercício</th><th>Séries</th><th>Repetições</th><th>Carga (kg)</th><th>Tempo (HH:MM)</th></tr>
                        <?php foreach($metricas["exercicios"] ?? [[]] as $i => $exercicio): ?>
                            <tr>
                                <td><input type="text" name="exercicios[<?= $i ?>][nome]" value="<?= h($exercicio["nome"] ?? "") ?>" placeholder="Supino"></td>
                                <td><input type="number" name="exercicios[<?= $i ?>][series]" min="1" max="999" value="<?= h($exercicio["series"] ?? "") ?>"></td>
                                <td><input type="number" name="exercicios[<?= $i ?>][repeticoes]" min="1" max="999" value="<?= h($exercicio["repeticoes"] ?? "") ?>"></td>
                                <td><input type="number" name="exercicios[<?= $i ?>][carga_kg]" min="0" max="1000" step="0.5" value="<?= h($exercicio["carga_kg"] ?? "") ?>"></td>
                                <td>
                                    <input type="text" name="exercicios[<?= $i ?>][tempo]" data-tempo size="5" inputmode="numeric" pattern="\d{1,2}:[0-5]\d"
                                           placeholder="00:15" title="Formato HH:MM, como 00:15" value="<?= h(minutos_para_hhmm($exercicio["tempo_min"] ?? null)) ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                    <button type="button" id="mais-exercicio">+ Exercício</button>
                </fieldset>
            <?php elseif($tipo === "natacao"): ?>
                <p><label>Distância (m) <input type="number" name="distancia_m" min="1" max="100000" value="<?= h($metricas["distancia_m"] ?? "") ?>"></label></p>
            <?php elseif($tipo === "luta"): ?>
                <p>
                    <label>Tipo de treino
                        <select name="tipo_treino">
                            <option value="">Não informar</option>
                            <?php foreach($tipos_luta as $valor => $rotulo): ?>
                                <option value="<?= $valor ?>" <?= ($metricas["tipo_treino"] ?? "") === $valor ? "selected" : "" ?>><?= h($rotulo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </p>
            <?php elseif(in_array($tipo, ["corrida", "caminhada", "ciclismo"], true)): ?>
                <p><label>Distância (km) <input type="number" name="distancia_km" min="0.01" max="1000" step="0.01" value="<?= h($metricas["distancia_km"] ?? "") ?>"></label></p>
            <?php endif; ?>
            <p>
                <label>Anotações das métricas
                    <input type="text" name="metricas" size="50" value="<?= h($metricas["texto"] ?? "") ?>"
                           placeholder="Detalhes livres, como percurso, clima ou como se sentiu">
                </label>
            </p>
            <p><label>Observações <input type="text" name="observacoes" value="<?= h($editar["observacoes"] ?? "") ?>"></label></p>
            <button type="submit">Salvar</button>
            <?php if($editar): ?>
                <a href="<?= h($voltar) ?>">Cancelar</a>
            <?php endif; ?>
        </form>
    </details>
</div>

<p><?= h(paginacao_texto($paginacao, "registro(s)")) ?></p>
<table border="1" cellpadding="6">
    <tr>
        <th><button type="submit" form="filtros" name="filtro[ordem]" value="data">Data<?= ordem_seta("data", $filtro) ?></button></th>
        <th><button type="submit" form="filtros" name="filtro[ordem]" value="duracao">Duração<?= ordem_seta("duracao", $filtro) ?></button></th>
        <th><button type="submit" form="filtros" name="filtro[ordem]" value="intensidade">Intensidade<?= ordem_seta("intensidade", $filtro) ?></button></th>
        <th>Métricas</th><th>Observações</th><th>Ações</th>
    </tr>
    <?php foreach($registros as $registro): ?>
        <tr>
            <td><?= h(data_br($registro["data"])) ?></td>
            <td><?= (int) $registro["duracao_minutos"] ?> min</td>
            <td><?= h($registro["intensidade"]) ?></td>
            <td><?= h($registro["resumo"]) ?></td>
            <td><?= h($registro["observacoes"]) ?></td>
            <td>
                <a href="<?= h($voltar) ?>&editar=<?= (int) $registro["id"] ?>">Editar</a>
                <form method="post" action="<?= h($voltar) ?>" style="display:inline"
                      onsubmit="return confirm('Excluir este registro?')">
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
