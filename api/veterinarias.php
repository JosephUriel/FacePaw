<?php
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/veterinarias-mapa.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}
usuario_actual($pdo);
header('Cache-Control: no-store');
try {
    out(['items' => veterinarias_publicas($pdo)]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    out(['error' => 'No se pudieron cargar las veterinarias.'], 503);
}
