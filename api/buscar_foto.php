<?php
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/busqueda-visual.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}

usuario_actual($pdo);
header('Cache-Control: no-store');

$foto = $_FILES['foto'] ?? [];
if (!valid_image($foto) || !is_uploaded_file($foto['tmp_name'])) {
    out(['error' => 'Selecciona una imagen válida de máximo 8 MB.'], 422);
}
$archivo = $foto['tmp_name'];
$mime = getimagesize($archivo)['mime'] ?? '';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    out(['error' => 'Usa una imagen JPG, PNG o WEBP.'], 422);
}

try {
    $visual = ai_visual_data_from_file($archivo, true, true);
    $resultado = buscar_con_datos_visuales($pdo, $archivo, $visual, '');
    $items = array_map(static fn (array $reporte): array => [
        'id' => (int) $reporte['id'],
        'tipo' => $reporte['tipo'],
        'nombre' => $reporte['nombre'],
        'especie' => $reporte['especie'],
        'zona' => $reporte['direccion_referencia'],
        'foto' => $reporte['archivo'],
        'exacta' => $reporte['exacta'],
        'similitud' => $reporte['similitud'],
    ], $resultado['coincidencias']);
    out([
        'ia_disponible' => $visual !== null,
        'especie_detectada' => $resultado['especie_detectada'],
        'items' => $items,
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    out(['error' => 'No se pudo completar la búsqueda. Inténtalo otra vez.'], 500);
}
