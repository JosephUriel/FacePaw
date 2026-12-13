<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr($titulo)) ?> · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/ingresar.css?v=20261123-google-icono')) ?>">
</head>
<body class="refined-page login-page">
<?php include __DIR__ . '/nav.php'; ?>
<main class="wrap login-main">
    <?php $destinoIngreso = $veterinaria ? '?destino=veterinaria' : ''; ?>
    <div class="login-shell">
        <div class="login-photo" aria-hidden="true"></div>
        <section class="login-panel" aria-labelledby="recovery-title">
            <div class="login-content">
                <div class="login-heading"><h1 id="recovery-title"><?= h(tr($titulo)) ?></h1></div>
                <?php if (!empty($restablecer)): ?>
                    <?php if (!$valido): ?>
                        <p class="alert" role="status"><?= h(tr('Este enlace venció, ya se usó o no es válido. Solicita uno nuevo.')) ?></p>
                        <p class="login-signup"><a href="<?= h(url('recuperar-contrasena.php' . $destinoIngreso)) ?>"><?= h(tr('Solicitar otro enlace')) ?></a></p>
                    <?php else: ?>
                        <?php if ($error !== ''): ?><p class="alert error" role="alert"><?= h(tr($error)) ?></p><?php endif; ?>
                        <form class="login-form" method="post">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <div class="field">
                                <label for="password"><?= h(tr('Nueva contraseña')) ?></label>
                                <input type="password" name="password" id="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            </div>
                            <div class="field">
                                <label for="confirmacion"><?= h(tr('Confirma la nueva contraseña')) ?></label>
                                <input type="password" name="confirmacion" id="confirmacion" minlength="8" maxlength="72" autocomplete="new-password" required>
                            </div>
                            <button class="auth-submit login-submit" type="submit"><?= h(tr('Guardar contraseña')) ?></button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($enviado): ?>
                    <?php if (recuperacion_local()): ?>
                        <p class="alert" role="status">Si el correo está registrado, el enlace aparece en la bandeja local y vence en 15 minutos.</p>
                        <p class="login-signup"><a href="http://localhost:8025/">Abrir la bandeja de pruebas</a></p>
                    <?php else: ?>
                        <p class="alert" role="status"><?= h(tr('Si el correo está registrado, recibirás un enlace que vence en 15 minutos. Revisa también la carpeta de spam.')) ?></p>
                    <?php endif; ?>
                <?php elseif (!$disponible): ?>
                    <p class="alert" role="status"><?= h(tr('La recuperación por correo aún no está disponible. Comunícate con soporte de FacePaw para recuperar tu cuenta.')) ?></p>
                <?php else: ?>
                    <p><?= h(tr('Escribe el correo de tu cuenta de FacePaw. Te enviaremos un enlace para cambiar tu contraseña.')) ?></p>
                    <form class="login-form" method="post">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <div class="field">
                            <label for="correo"><?= h(tr('Correo electrónico')) ?></label>
                            <input type="email" name="correo" id="correo" maxlength="190" autocomplete="email" required>
                        </div>
                        <button class="auth-submit login-submit" type="submit"><?= h(tr('Enviar enlace')) ?></button>
                    </form>
                <?php endif; ?>
                <p class="login-signup"><a href="<?= h(url('ingresar.php' . $destinoIngreso)) ?>"><?= h(tr('Volver a iniciar sesión')) ?></a></p>
            </div>
        </section>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
