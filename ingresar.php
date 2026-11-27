<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/google-auth.php';
require_once __DIR__ . '/app/adopciones.php';

$destination = $_GET['destino'] ?? '';
$vetLogin = $destination === 'veterinaria';
$error = $vetLogin ? '' : ($_SESSION['google_login_error'] ?? '');
if (!$vetLogin) unset($_SESSION['google_login_error']);
$googleReady = !$vetLogin && google_oauth_settings() !== null;
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $correo = trim((string) filter_input(INPUT_POST, 'correo'));

    try {
        $s = db()->prepare('SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo=? AND activo=1 LIMIT 1');
        $s->execute([$correo]);
        $u = $s->fetch();

        $password = filter_input(INPUT_POST, 'password') ?? '';
        if ($u && $u['password_hash'] && password_verify($password, $u['password_hash'])
            && (!$vetLogin || veterinaria_activa((int) $u['id']))) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id' => (int) $u['id'],
                'nombre' => $u['nombre'],
                'correo' => $u['correo'],
                'rol' => $u['rol']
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
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $vetLogin ? 'Acceso para veterinarias' : 'Iniciar sesión' ?> · PetLocate</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/ingresar.css?v=20261123-google-icono')) ?>">
    <script src="<?= h(url('assets/pages/ingresar.js')) ?>" defer></script>
</head>
<body class="refined-page login-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap login-main">
    <div class="login-shell">
        <div class="login-photo" aria-hidden="true"></div>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-content">
                <div class="login-heading">
                    <h1 id="login-title"><?= $vetLogin ? 'Acceso para veterinarias' : 'Inicia sesión' ?></h1>
                    <p><?= $vetLogin ? 'Ingresa con el correo y la contraseña de tu veterinaria para gestionar adopciones.' : 'Accede a tu cuenta para publicar y gestionar tus reportes.' ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert error login-error" id="login-error" role="alert"><?= h($error) ?></div>
                <?php endif; ?>

                <form class="login-form" method="post"<?= $error ? ' aria-describedby="login-error"' : '' ?>>
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                    <div class="field">
                        <label for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" value="<?= h($correo) ?>" placeholder="nombre@ejemplo.com" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                    </div>

                    <div class="field">
                        <label for="password">Contraseña</label>
                        <div class="login-password">
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="login-password-toggle" aria-controls="password" hidden>Mostrar</button>
                        </div>
                    </div>

                    <button class="auth-submit login-submit" type="submit">
                        Iniciar sesión <span aria-hidden="true">→</span>
                    </button>
                </form>

                <?php if ($googleReady): ?>
                    <form class="login-google" method="post" action="<?= h(url('google-callback.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="destino" value="<?= ($_GET['destino'] ?? '') === 'cuenta' ? 'cuenta' : '' ?>">
                        <button type="submit" class="login-google-button">
                            <img src="<?= h(url('assets/google-g.png')) ?>" alt="" width="200" height="204">
                            <span>Continuar con Google</span>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($vetLogin): ?>
                    <p class="login-signup"><a href="<?= h(url('ingresar.php')) ?>">Volver al acceso general</a></p>
                <?php else: ?>
                    <p class="login-signup">¿Aún no tienes cuenta? <a href="<?= h(url('registro.php')) ?>">Crea una cuenta</a></p>
                    <p class="login-signup"><a href="<?= h(url('ingresar.php?destino=veterinaria')) ?>">Acceso para veterinarias</a></p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
