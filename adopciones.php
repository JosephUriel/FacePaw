<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/adopciones.php';

$isAdmin = admin_activo();
$adminPreview = $isAdmin && ($_GET['vista'] ?? '') === 'admin';
$adminSection = 'adopciones';
$catalogPage = 'adopciones.php?' . ($adminPreview ? 'vista=admin&' : '') . 'pagina=';
if ($adminPreview) header('Cache-Control: no-store');

$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
$limite = 12;
$adopciones = [];
$adopcionesError = false;
$hayMas = false;
try {
    $adopciones = adopciones_publicas($limite + 1, ($pagina - 1) * $limite);
    $hayMas = count($adopciones) > $limite;
    if ($hayMas) {
        array_pop($adopciones);
    }
} catch (PDOException $e) {
    $adopcionesError = true;
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1<?= $adminPreview ? ', viewport-fit=cover' : '' ?>">
    <title><?= h(tr('Mascotas en adopción · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/adopciones.css?v=1')) ?>">
    <?php if ($adminPreview): ?>
        <link rel="stylesheet" href="<?= h(url('assets/mobile-ui.css?v=20261118-2')) ?>">
        <link rel="stylesheet" href="<?= h(url('assets/pages/admin.css?v=6')) ?>">
    <?php endif; ?>
</head>
<body class="refined-page<?= $adminPreview ? ' admin-page' : '' ?>">
<?php if ($adminPreview): ?>
    <div class="admin-shell">
        <?php include __DIR__ . '/partials/admin-menu.php'; ?>
<?php else: ?>
    <?php include __DIR__ . '/partials/nav.php'; ?>
<?php endif; ?>
<main class="<?= $adminPreview ? 'admin-main' : 'wrap' ?>">
    <div class="<?= $adminPreview ? 'admin-section-head' : 'page-title' ?> adoption-heading">
        <div>
            <h1><?= h(tr('Mascotas en adopción')) ?></h1>
            <p class="sub"><?= h(tr('Conoce a las mascotas y consulta directamente con la veterinaria que las publicó.')) ?></p>
        </div>
        <?php if ($isAdmin): ?>
            <a class="ui-button ui-button-outline" href="<?= h(url('admin.php?seccion=adopciones')) ?>"><?= h(tr('Administrar adopciones')) ?></a>
        <?php else: ?>
            <a class="ui-button ui-button-outline" href="<?= h(url('panel-adopciones.php')) ?>"><?= h(tr('Panel de veterinarias')) ?></a>
        <?php endif; ?>
    </div>
    <?php include __DIR__ . '/partials/adopcion-tarjetas.php'; ?>
    <?php if (!$adopcionesError && ($pagina > 1 || $hayMas)): ?>
        <nav class="adoption-actions adoption-pagination" aria-label="Páginas de adopciones">
            <?php if ($pagina > 1): ?>
                <a class="ui-button ui-button-outline" href="<?= h(url($catalogPage . ($pagina - 1))) ?>"><?= h(tr('Anterior')) ?></a>
            <?php endif; ?>
            <?php if ($hayMas): ?>
                <a class="ui-button ui-button-outline" href="<?= h(url($catalogPage . ($pagina + 1))) ?>"><?= h(tr('Siguiente')) ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php if ($adminPreview): ?>
    </div>
<?php else: ?>
    <?php include __DIR__ . '/partials/footer.php'; ?>
<?php endif; ?>
</body>
</html>
