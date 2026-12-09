<?php
require_once __DIR__ . '/app/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $motivo = trim($_POST['motivo'] ?? '');

    if (strlen($motivo) < 5) {
        $error = 'Describe brevemente el motivo.';
    } else {
        try {
            $s = db()->prepare('INSERT INTO denuncias(reporte_id, usuario_id, motivo) VALUES(?, ?, ?)');
            $s->execute([$id, logged_user()['id'], $motivo]);
            header('Location: ' . url('detalle.php?id=' . $id . '&denuncia=ok'));
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo enviar el reporte. Comprueba el identificador.';
        }
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportar publicación</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/denunciar.css')) ?>">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap">
    <div class="page-title">
        <h1><?= h(tr('Reportar publicación sospechosa')) ?></h1>
        <p class="sub">El equipo administrador podrá revisar el aviso.</p>
    </div>

    <div class="form-card report-abuse-card">
        <?php if ($error): ?>
            <div class="alert error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <div class="field">
                <label for="motivo">Motivo del reporte</label>
                <textarea id="motivo" name="motivo" required minlength="5" maxlength="1500" placeholder="Ej. la foto parece falsa, información incorrecta..."></textarea>
            </div>

            <button class="report-abuse-submit">Enviar a revisión</button>
        </form>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
