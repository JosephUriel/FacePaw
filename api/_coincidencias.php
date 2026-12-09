<?php
// Reutiliza las funciones de la web: ai_embedding_from_file(), cosine_similarity(), local_visual_similarity()
require_once __DIR__ . '/../app/bootstrap.php';

const UMBRAL_LOCAL = 0.88;  // similitud aproximada por colores (sin servicio de IA)

function ruta_foto(?string $archivo): ?string {
  if (!$archivo || strpos($archivo, 'uploads/') !== 0 || strpos($archivo, '..') !== false) return null;
  $ruta = __DIR__ . '/../' . $archivo;
  return is_file($ruta) ? $ruta : null;
}

function embedding_de(PDO $pdo, array $foto, bool $generar, string $especie = ''): ?array {
  if (!empty($foto['embedding'])) {
    $v = json_decode($foto['embedding'], true);
    if (is_array($v) && count($v) === 512) return $v;
  }
  if (!$generar) return null;
  $ruta = ruta_foto($foto['archivo'] ?? null);
  if (!$ruta) return null;
  $visual = ai_visual_data_from_file($ruta, false, in_array(strtolower(trim($especie)), ['perro', 'gato'], true));
  $v = $visual['embedding'] ?? null;
  if ($v) {
    $pdo->prepare("UPDATE fotos SET embedding = ? WHERE id = ?")
        ->execute([json_encode($v), $foto['id']]);
  }
  guardar_identidad_foto($pdo, (int) $foto['id'], $especie, $visual['identidad'] ?? null);
  return $v;
}

// Compara un reporte con los del tipo opuesto y guarda las coincidencias. Devuelve cuántas encontró.
function buscar_coincidencias(PDO $pdo, int $reporteId): int {
  $st = $pdo->prepare("SELECT id, tipo, especie, estado FROM reportes WHERE id = ?");
  $st->execute([$reporteId]);
  $r = $st->fetch();
  if (!$r || $r['estado'] !== 'activo') return 0;

  $st = $pdo->prepare("SELECT id, archivo, embedding FROM fotos WHERE reporte_id = ? ORDER BY id LIMIT 1");
  $st->execute([$reporteId]);
  $foto = $st->fetch();
  $rutaMia = $foto ? ruta_foto($foto['archivo']) : null;
  if (!$rutaMia) return 0;
  $embMio = embedding_de($pdo, $foto, true, $r['especie']);

  $opuesto = $r['tipo'] === 'perdida' ? 'encontrada' : 'perdida';
  $st = $pdo->prepare("SELECT r.id, f.id AS foto_id, f.archivo, f.embedding
      FROM reportes r
      JOIN fotos f ON f.id = (SELECT MIN(id) FROM fotos WHERE reporte_id = r.id)
      WHERE r.tipo = ? AND r.estado = 'activo' AND r.id <> ? AND LOWER(r.especie) = LOWER(?)
      ORDER BY r.creado_en DESC LIMIT 200");
  $st->execute([$opuesto, $reporteId, $r['especie']]);

  $guardadas = 0;
  foreach ($st->fetchAll() as $c) {
    $rutaOtro = ruta_foto($c['archivo']);
    if (!$rutaOtro) continue;

    $embOtro = embedding_de($pdo, ['id' => $c['foto_id'], 'archivo' => $c['archivo'], 'embedding' => $c['embedding']], false);
    if ($embMio && $embOtro) {
      $sim = cosine_similarity($embMio, $embOtro);
      $umbral = UMBRAL_SIMILITUD_CLIP;
    } else {
      $sim = local_visual_similarity($rutaMia, $rutaOtro);
      $umbral = UMBRAL_LOCAL;
    }
    if ($sim === null || $sim < $umbral) continue;

    [$perdido, $encontrado] = $r['tipo'] === 'perdida'
      ? [$reporteId, (int)$c['id']]
      : [(int)$c['id'], $reporteId];

    $conflicto = db_postgres($pdo)
      ? 'ON CONFLICT (reporte_perdido_id, reporte_encontrado_id) DO UPDATE SET similitud = EXCLUDED.similitud'
      : 'ON DUPLICATE KEY UPDATE similitud = VALUES(similitud)';
    $pdo->prepare('INSERT INTO coincidencias (reporte_perdido_id, reporte_encontrado_id, similitud) VALUES (?,?,?) ' . $conflicto)
        ->execute([$perdido, $encontrado, round(max(0, min(1, $sim)), 6)]);
    $guardadas++;
  }
  return $guardadas;
}
