<?php require_once __DIR__ . '/mapa-recursos.php'; ?>
<?php foreach ($petLocateMapScripts as $name => $src): ?>
    <?php if ($name === 'styles') continue; ?>
    <link rel="prefetch" href="<?= h($src) ?>">
<?php endforeach; ?>
<?php foreach ($petLocateMapStylesheets as $href): ?>
    <link rel="prefetch" href="<?= h($href) ?>">
<?php endforeach; ?>
<script defer src="<?= h($petLocateMapScripts['styles']) ?>" data-prefetch-map-style></script>
