<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/google-auth.php';

$destination = $_GET['destino'] ?? '';
$vetLogin = $destination === 'veterinaria';
if ($vetLogin && logged_user()) {
    header('Location: ' . url('panel-adopciones.php'), true, 303);
    exit;
}

$error = $_SESSION['google_login_error'] ?? '';
unset($_SESSION['google_login_error']);
$passwordReset = !empty($_SESSION['password_reset_ok']);
unset($_SESSION['password_reset_ok']);
$googleSettings = google_oauth_settings();
$googleReady = $googleSettings !== null && google_oauth_web_origin_matches($googleSettings['redirect_uri']);
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $correo = trim((string) filter_input(INPUT_POST, 'correo'));

    try {
        $s = db()->prepare('SELECT * FROM usuarios WHERE correo=? AND activo=1 LIMIT 1');
        $s->execute([$correo]);
        $u = $s->fetch();

        $password = filter_input(INPUT_POST, 'password') ?? '';
        if ($u && $u['password_hash'] && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id' => (int) $u['id'],
                'nombre' => $u['nombre'],
                'correo' => $u['correo'],
                'rol' => $u['rol'],
                'version_acceso' => (int) ($u['version_acceso'] ?? 0),
            ];
            header('Location: ' . url(match ($destination) {
                'veterinaria' => 'panel-adopciones.php',
                'cuenta' => 'mi-cuenta.php',
                default => 'mis-reportes.php',
            }));
            exit;
        }

        $error = 'El correo o la contraseña son incorrectos. Revisa tus datos e inténtalo de nuevo.';
    } catch (Throwable $e) {
        $error = 'No pudimos iniciar sesión. Inténtalo de nuevo en unos minutos.';
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $vetLogin ? h(tr('Acceso para veterinarias')) : h(tr('Iniciar sesión')) ?> · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/ingresar.css?v=20261123-google-icono')) ?>">
    <script src="<?= h(url('assets/pages/ingresar.js?v=20261207-idiomas')) ?>" defer></script>
</head>
<body class="refined-page login-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap login-main">
    <div class="login-shell">
        <div class="login-photo" aria-hidden="true"></div>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-content">
                <div class="login-heading">
                    <h1 id="login-title"><?= $vetLogin ? h(tr('Acceso para veterinarias')) : h(tr('Inicia sesión')) ?></h1>
                    <p><?= $vetLogin ? h(tr('Inicia sesión con la cuenta de FacePaw asociada al correo de tu veterinaria.')) : h(tr('Accede a tu cuenta para publicar y gestionar tus reportes.')) ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert error login-error" id="login-error" role="alert"><?= h(tr($error)) ?></div>
                <?php endif; ?>
                <?php if ($passwordReset): ?>
                    <p class="alert" role="status"><?= h(tr('Tu contraseña se actualizó. Ya puedes iniciar sesión.')) ?></p>
                <?php endif; ?>

                <form class="login-form" method="post"<?= $error ? ' aria-describedby="login-error"' : '' ?>>
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                    <div class="field">
                        <label for="correo"><?= h(tr('Correo electrónico')) ?></label>
                        <input type="email" id="correo" name="correo" value="<?= h($correo) ?>" placeholder="nombre@ejemplo.com" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                    </div>

                    <div class="field">
                        <label for="password"><?= h(tr('Contraseña')) ?></label>
                        <div class="login-password">
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="login-password-toggle" aria-controls="password" data-hide-label="<?= h(tr('Ocultar')) ?>" hidden><?= h(tr('Mostrar')) ?></button>
                        </div>
                    </div>

                    <button class="auth-submit login-submit" type="submit">
                        <?= h(tr('Iniciar sesión')) ?> <span aria-hidden="true">→</span>
                    </button>
                </form>
                <p class="login-signup"><a href="<?= h(url('recuperar-contrasena.php' . ($vetLogin ? '?destino=veterinaria' : ''))) ?>"><?= h(tr('Olvidé mi contraseña')) ?></a></p>

                <?php if ($googleReady): ?>
                    <form class="login-google" method="post" action="<?= h(url('google-callback.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="destino" value="<?= h(in_array($destination, ['cuenta', 'veterinaria'], true) ? $destination : '') ?>">
                        <button type="submit" class="login-google-button">
                            <img src="<?= h(url('assets/google-g.png')) ?>" alt="" width="200" height="204">
                            <span><?= h(tr('Continuar con Google')) ?></span>
                        </button>
                    </form>
                <?php elseif ($googleSettings !== null): ?>
                    <p class="login-signup"><?= h(tr('Google no está disponible en esta dirección. Puedes entrar con tu correo y contraseña de FacePaw.')) ?></p>
                <?php endif; ?>

                <?php if ($vetLogin): ?>
                    <p class="login-signup"><a href="<?= h(url('ingresar.php')) ?>"><?= h(tr('Volver al acceso general')) ?></a></p>
                <?php else: ?>
                    <p class="login-signup"><?= h(tr('¿Aún no tienes cuenta?')) ?> <a href="<?= h(url('registro.php')) ?>"><?= h(tr('Crea una cuenta')) ?></a></p>
                    <p class="login-signup"><a href="<?= h(url('ingresar.php?destino=veterinaria')) ?>"><?= h(tr('Acceso para veterinarias')) ?></a></p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
