<?php
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/campanas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}

usuario_actual($pdo);
header('Cache-Control: no-store');
try {
    $sedes = sedes_publicas_campanas($pdo);
    foreach ($sedes as &$sede) {
        $sede['horario'] = horario_sede_campana($sede);
    }
    unset($sede);
    out(['items' => $sedes]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    out(['error' => 'No se pudieron cargar las campañas.'], 503);
}
