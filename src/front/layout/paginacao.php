<?php // Navegação entre páginas, abaixo das listas. Usa $paginacao (src/funcoes/paginacao.php). ?>
<?php if($paginacao["paginas"] > 1): ?>
    <nav class="paginacao" aria-label="Páginas">
        <?php if($paginacao["pagina"] > 1): ?>
            <a href="<?= h(pagina_url($paginacao["url"], $paginacao["pagina"] - 1)) ?>">« Anterior</a>
        <?php endif; ?>

        <?php foreach($paginacao["numeros"] as $numero): ?>
            <?php if($numero === null): ?>
                <span>…</span>
            <?php elseif($numero === $paginacao["pagina"]): ?>
                <strong aria-current="page"><?= $numero ?></strong>
            <?php else: ?>
                <a href="<?= h(pagina_url($paginacao["url"], $numero)) ?>"><?= $numero ?></a>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if($paginacao["pagina"] < $paginacao["paginas"]): ?>
            <a href="<?= h(pagina_url($paginacao["url"], $paginacao["pagina"] + 1)) ?>">Próxima »</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
