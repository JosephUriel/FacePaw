<?php require_once __DIR__ . '/mapa-recursos.php'; ?>
<link rel="preconnect" href="https://unpkg.com">
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<link rel="preload" as="script" href="<?= h($petLocateMapScripts['leaflet']) ?>">
<link rel="preload" as="script" href="<?= h($petLocateMapScripts['styles']) ?>">
<script defer src="<?= h($petLocateMapScripts['maplibre']) ?>"></script>
<script defer id="petlocate-map-adapter" src="<?= h($petLocateMapScripts['adapter']) ?>"></script>
<?php foreach ($petLocateMapStylesheets as $href): ?>
    <link rel="stylesheet" href="<?= h($href) ?>">
<?php endforeach; ?>
