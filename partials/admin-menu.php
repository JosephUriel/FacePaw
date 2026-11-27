<?php
require __DIR__ . '/nav-icons.php';
$adminMenu = [
    'estadisticas' => ['Estadísticas', 'admin.php', 'stats'],
    'mascotas' => ['Mascotas', 'admin.php?seccion=mascotas', 'reports'],
    'clinicas' => ['Clínicas', 'veterinarias.php', 'clinic'],
    'adopciones' => ['Adopciones', 'admin.php?seccion=adopciones', 'adoption'],
];
?>
<aside class="admin-sidebar">
    <a class="admin-brand" href="<?= h(url('admin.php')) ?>">
        <strong>PetLocate</strong>
        <span>Administración</span>
    </a>
    <nav class="admin-menu" aria-label="Administración">
        <?php foreach ($adminMenu as $key => [$label, $destination, $icon]): ?>
            <a href="<?= h(url($destination)) ?>"<?= $adminSection === $key ? ' aria-current="page"' : '' ?>>
                <?php $navIcon($icon); ?>
                <span><?= h($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-bottom">
        <a href="<?= h(url('mi-cuenta.php')) ?>">Mi cuenta</a>
        <a href="<?= h(url('index.php')) ?>">Ir a PetLocate <span aria-hidden="true">↗</span></a>
    </div>
</aside>
