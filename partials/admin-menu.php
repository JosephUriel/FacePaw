<?php
require __DIR__ . '/nav-icons.php';
$adminMenu = [
    'estadisticas' => ['Estadísticas', 'admin.php', 'stats'],
    'mascotas' => ['Mascotas', 'admin.php?seccion=mascotas', 'reports'],
    'clinicas' => ['Clínicas', 'veterinarias.php', 'clinic'],
    'adopciones' => ['Adopciones', 'admin.php?seccion=adopciones', 'adoption'],
    'campanas' => ['Campañas', 'admin-campanas.php', 'map'],
];
?>
<link rel="stylesheet" href="<?= h(url('assets/facepaw.css?v=20261205-pin-ampliado')) ?>">
<aside class="admin-sidebar">
    <a class="admin-brand" href="<?= h(url('admin.php')) ?>">
        <?php include __DIR__ . '/facepaw-logo.php'; ?>
        <span><?= h(tr('Administración')) ?></span>
    </a>
    <nav class="admin-menu" aria-label="<?= h(tr('Administración')) ?>">
        <?php foreach ($adminMenu as $key => [$label, $destination, $icon]): ?>
            <a href="<?= h(url($destination)) ?>"<?= $adminSection === $key ? ' aria-current="page"' : '' ?>>
                <?php $navIcon($icon); ?>
                <span><?= h(tr($label)) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-bottom">
        <a href="<?= h(url('mi-cuenta.php')) ?>"><?= h(tr('Mi cuenta')) ?></a>
        <a href="<?= h(url('index.php')) ?>"><?= h(tr('Ir a FacePaw')) ?> <span aria-hidden="true">↗</span></a>
    </div>
</aside>
