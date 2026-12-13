<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/recuperacion.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$disponible = recuperacion_disponible();
$enviado = false;
$veterinaria = ($_GET['destino'] ?? '') === 'veterinaria';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $disponible) {
    csrf_check(403);
    $inicio = hrtime(true);
    $correo = trim((string) filter_input(INPUT_POST, 'correo'));
    if (strlen($correo) <= 190 && filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo = db();
            $origen = $_SERVER['REMOTE_ADDR'] ?? 'desconocido';
            if (getenv('VERCEL') === '1') {
                $direccion = $_SERVER['HTTP_X_VERCEL_FORWARDED_FOR'] ?? '';
                if (filter_var($direccion, FILTER_VALIDATE_IP)) $origen = $direccion;
            }
            if (recuperacion_limite($pdo, 'solicitud:' . $origen, 12)) recuperacion_solicitar($pdo, $correo, $veterinaria);
        } catch (Throwable $error) {
            error_log('FacePaw: error al solicitar recuperación (' . $error->getCode() . ').');
        }
    }
    // La respuesta no indica si el correo existe, incluso cuando el proveedor falla.
    $restante = (RECUPERACION_ENVIO_MS + 300) * 1000 - intdiv(hrtime(true) - $inicio, 1000);
    if ($restante > 0) usleep($restante);
    $enviado = true;
}

$titulo = 'Olvidé mi contraseña';
require __DIR__ . '/partials/recuperacion-formulario.php';
