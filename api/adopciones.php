<?php
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/adopciones.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}
usuario_actual($pdo);

$offset = filter_var($_GET['offset'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($offset === false) out(['error' => 'Posición no válida.'], 422);

try {
    $limite = 12;
    $filas = adopciones_publicas($limite + 1, $offset);
    out(['items' => array_slice($filas, 0, $limite), 'hay_mas' => count($filas) > $limite]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    out(['error' => 'No se pudieron cargar las adopciones.'], 503);
}
