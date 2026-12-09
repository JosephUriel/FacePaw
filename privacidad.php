<?php
require_once __DIR__ . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Privacidad y seguridad')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
</head>
<body>

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap">
    <div class="page-title">
        <h1><?= h(tr('Privacidad y seguridad')) ?></h1>
    </div>

    <div class="form-card">
        <h2>Cuida tu información</h2>
        <ul>
            <li>Los datos de contacto se muestran solo al usuario que inició sesión y pulsa Contactar.</li>
            <li>Publica una referencia cercana y evita mostrar direcciones privadas o datos sensibles en las fotos.</li>
            <li>Verifica a la persona antes de entregar a tu mascota y acuerda un lugar público.</li>
            <li>El parecido por IA es orientativo y no confirma identidad.</li>
        </ul>
        <p class="sub">Este prototipo necesita una revisión legal y de seguridad antes de su uso en producción.</p>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
