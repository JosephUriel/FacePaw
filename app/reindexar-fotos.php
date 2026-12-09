<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

$pdo = db();
$buscar = $pdo->prepare("SELECT f.id, f.archivo, r.especie, (f.embedding IS NULL OR f.embedding = '') AS falta_clip,
                                (i.foto_id IS NULL AND LOWER(TRIM(r.especie)) IN ('perro', 'gato')) AS falta_identidad
                         FROM fotos f JOIN reportes r ON r.id = f.reporte_id
                         LEFT JOIN fotos_identidad i ON i.foto_id = f.id AND i.modelo = ?
                         WHERE f.id > ? AND r.estado = 'activo' AND ((f.embedding IS NULL OR f.embedding = '')
                               OR (i.foto_id IS NULL AND LOWER(TRIM(r.especie)) IN ('perro', 'gato')))
                         ORDER BY f.id LIMIT 100");
$guardar = $pdo->prepare("UPDATE fotos SET embedding = ? WHERE id = ? AND (embedding IS NULL OR embedding = '')");
$ultimoId = 0;
$guardadas = 0;
$especializadas = 0;
$pendientes = 0;

do {
    $buscar->execute([MODELO_IDENTIDAD_MASCOTA, $ultimoId]);
    $fotos = $buscar->fetchAll();
    foreach ($fotos as $foto) {
        $ultimoId = $foto['id'];
        $ruta = local_upload_path($foto['archivo']);
        $visual = $ruta ? ai_visual_data_from_file($ruta, false, (bool) $foto['falta_identidad']) : null;
        if ($visual === null) {
            $pendientes++;
            continue;
        }
        if ($foto['falta_clip']) {
            $guardar->execute([json_encode($visual['embedding'], JSON_THROW_ON_ERROR), $ultimoId]);
            $guardadas += $guardar->rowCount();
        }
        if ($foto['falta_identidad']) {
            if (guardar_identidad_foto($pdo, (int) $ultimoId, $foto['especie'], $visual['identidad'] ?? null)) $especializadas++;
            else $pendientes++;
        }
    }
} while (count($fotos) === 100);

echo "Vectores CLIP guardados: $guardadas. Vectores especializados guardados: $especializadas. Fotos pendientes: $pendientes.\n";
exit($pendientes > 0 ? 1 : 0);
