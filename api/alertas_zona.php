<?php
require __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/alertas-zona.php';

$usuario = (int) usuario_actual($pdo)['id'];
$metodo = $_SERVER['REQUEST_METHOD'];
header('Cache-Control: no-store');

if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}

try {
    if ($metodo === 'POST') {
        $datos = json_decode(file_get_contents('php://input'), true);
        if (!is_array($datos)) {
            out(['error' => 'Envía una configuración válida.'], 422);
        }
        if (($datos['accion'] ?? '') === 'desactivar') {
            desactivar_zona_alertas($pdo, $usuario);
        } else {
            guardar_zona_alertas($pdo, $usuario, $datos);
        }
    }
    out(['zona' => zona_alertas($pdo, $usuario), 'radios_km' => RADIOS_ALERTA_KM]);
} catch (InvalidArgumentException $e) {
    out(['error' => $e->getMessage()], 422);
} catch (PDOException $e) {
    error_log($e->getMessage());
    out(['error' => 'No se pudo acceder a las alertas por ubicación.'], 500);
}
