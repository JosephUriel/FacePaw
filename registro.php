<?php
require_once __DIR__ . '/app/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_VALIDATE_EMAIL);
    $pass = $_POST['password'] ?? '';

    if (!$nombre || !$correo || strlen($pass) < 8) {
        $error = 'Completa los campos. La contraseña debe tener al menos 8 caracteres.';
    } else {
        try {
            $s = db()->prepare("INSERT INTO usuarios(nombre, correo, password_hash, rol) VALUES(?, ?, ?, 'usuario')");
            $s->execute([$nombre, $correo, password_hash($pass, PASSWORD_DEFAULT)]);

            $_SESSION['usuario'] = [
                'id' => (int) db()->lastInsertId(),
                'nombre' => $nombre,
                'correo' => $correo,
                'rol' => 'usuario'
            ];
            session_regenerate_id(true);
            header('Location: ' . url('mis-reportes.php'));
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo crear la cuenta. Puede que el correo ya esté registrado.';
        }
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Crear cuenta')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/ingresar.css')) ?>">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap">
    <div class="page-title">
        <h1><?= h(tr('Crea tu cuenta')) ?></h1>
        <p class="sub"><?= h(tr('Tus datos de contacto no se muestran públicamente.')) ?></p>
    </div>

    <div class="form-card auth-card auth-card-register">
        <?php if ($error): ?>
            <div class="alert error"><?= h(tr($error)) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <div class="field">
                <label for="nombre"><?= h(tr('Nombre completo')) ?></label>
                <input id="nombre" name="nombre" required maxlength="120">
            </div>

            <div class="field">
                <label for="correo"><?= h(tr('Correo')) ?></label>
                <input id="correo" type="email" name="correo" required>
            </div>

            <div class="field">
                <label for="password"><?= h(tr('Contraseña (mínimo 8 caracteres)')) ?></label>
                <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
            </div>

            <button class="auth-submit"><?= h(tr('Crear cuenta')) ?></button>
        </form>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
