<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/recuperacion.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
$veterinaria = ($_GET['destino'] ?? '') === 'veterinaria';
$destino = $veterinaria ? '?destino=veterinaria' : '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['recuperacion_hash']);
    if (is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token)) {
        $_SESSION['recuperacion_hash'] = hash('sha256', $token);
    }
    header('Location: ' . url('restablecer-contrasena.php' . $destino), true, 303);
    exit;
}

$restablecer = true;
$titulo = 'Elige una nueva contraseña';
$error = '';
$hash = $_SESSION['recuperacion_hash'] ?? '';
$valido = false;
try {
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post) csrf_check(403);
    $valido = $hash !== '' && recuperacion_validar(db(), $hash);
    if ($post && $valido) {
        $password = (string) filter_input(INPUT_POST, 'password');
        $confirmacion = (string) filter_input(INPUT_POST, 'confirmacion');
        if (strlen($password) > 72 || str_contains($password, "\0") || !preg_match('/^.{8,}$/usD', $password)) {
            $error = 'Usa al menos 8 caracteres y hasta 72 bytes.';
        } elseif ($password !== $confirmacion) {
            $error = 'La nueva contraseña y su confirmación no coinciden.';
        } elseif (recuperacion_cambiar(db(), $hash, $password)) {
            unset($_SESSION['recuperacion_hash'], $_SESSION['usuario'], $_SESSION['google_oauth_flow'], $_SESSION['csrf']);
            session_regenerate_id(true);
            $_SESSION['password_reset_ok'] = true;
            header('Location: ' . url('ingresar.php' . $destino), true, 303);
            exit;
        } else {
            $valido = false;
        }
    }
} catch (Throwable $exception) {
    $valido = false;
    error_log('FacePaw: error al restablecer contraseña (' . $exception->getCode() . ').');
}

require __DIR__ . '/partials/recuperacion-formulario.php';
