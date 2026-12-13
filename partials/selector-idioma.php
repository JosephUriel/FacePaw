<?php (static function (): void { ?>
<details class="nav-language">
    <summary class="nav-control" aria-label="<?= h(tr('Idioma')) ?>: <?= h(IDIOMAS[idioma()]) ?>">
        <span><?= h(strtoupper(idioma())) ?></span>
    </summary>
    <ul class="nav-language-list" aria-label="<?= h(tr('Idioma')) ?>">
        <?php foreach (IDIOMAS as $codigo => $etiqueta): ?>
            <li><a href="<?= h(url_idioma(parametros_idioma() + ['idioma' => $codigo])) ?>"
                lang="<?= h($codigo) ?>"<?= $codigo === idioma() ? ' aria-current="true"' : '' ?>><?= h($etiqueta) ?></a></li>
        <?php endforeach; ?>
    </ul>
</details>
<?php })(); ?>
