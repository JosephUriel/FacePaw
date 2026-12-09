<?php
require "_base.php";
usuario_actual($pdo);

$limit  = max(1, min(200, (int)($_GET['limit'] ?? 20)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

$where = ["r.estado = 'activo'"];
$p = [];

$tipo = $_GET['tipo'] ?? '';
if (in_array($tipo, ['perdida', 'encontrada'], true)) {
  $where[] = "r.tipo = ?";
  $p[] = $tipo;
}

$especie = $_GET['especie'] ?? '';
$like = db_postgres($pdo) ? 'ILIKE' : 'LIKE';
if ($especie === 'Perro') {
  $where[] = "r.especie $like '%perro%'";
} elseif ($especie === 'Gato') {
  $where[] = "r.especie $like '%gato%'";
} elseif ($especie === 'Otros') {
  $where[] = "(r.especie NOT $like '%perro%' AND r.especie NOT $like '%gato%')";
}

$color = trim((string)($_GET['color'] ?? ''));
if ($color !== '') {
  $where[] = "r.color = ?";
  $p[] = $color;
}

// Cada palabra debe aparecer en alguno de los campos (sin importar mayúsculas ni acentos)
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
  foreach (array_slice(preg_split('/\s+/u', $q), 0, 6) as $w) {
    $w = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w);
    $where[] = "CONCAT_WS(' ', r.nombre, r.especie, r.color, r.descripcion, r.direccion_referencia) $like ?";
    $p[] = "%$w%";
  }
}

// Distancia (en metros) si la app manda su ubicación
$lat = (isset($_GET['lat']) && is_numeric($_GET['lat'])) ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && is_numeric($_GET['lng'])) ? (float)$_GET['lng'] : null;
$conDist = $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180;
$distSql = $conDist
  ? sprintf('(6371000 * ACOS(LEAST(1, COS(RADIANS(%1$F)) * COS(RADIANS(r.latitud)) * COS(RADIANS(r.longitud) - RADIANS(%2$F)) + SIN(RADIANS(%1$F)) * SIN(RADIANS(r.latitud)))))', $lat, $lng)
  : 'NULL';

$orden = (($_GET['orden'] ?? '') === 'cercanas' && $conDist)
  ? "distancia ASC, r.id DESC"
  : "r.creado_en DESC, r.id DESC";

$cond = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM reportes r WHERE $cond");
$st->execute($p);
$total = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT r.id, r.tipo, r.nombre, r.especie, r.color, r.patron, r.descripcion,
    r.fecha_evento, r.latitud, r.longitud, r.direccion_referencia,
    r.contacto_nombre, r.contacto_telefono, r.estado,
    $distSql AS distancia,
    (SELECT archivo FROM fotos f WHERE f.reporte_id = r.id ORDER BY f.id LIMIT 1) AS foto
  FROM reportes r
  WHERE $cond
  ORDER BY $orden
  LIMIT $limit OFFSET $offset");
$st->execute($p);
$rows = $st->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

foreach ($rows as &$r) {
  $f = $r['foto'] ?? '';
  $r['foto_url'] = ($f && strpos($f, 'uploads/') === 0) ? "$base/$f" : null;
  unset($r['foto']);
}
unset($r);

// Colores más usados (para el filtro), solo en la primera página
$colores = [];
if ($offset === 0) {
  $c = $pdo->query("SELECT color, COUNT(*) AS n FROM reportes
                    WHERE estado = 'activo' AND color <> ''
                    GROUP BY color ORDER BY n DESC LIMIT 16");
  $colores = $c->fetchAll(PDO::FETCH_COLUMN);
}

out(["total" => $total, "items" => $rows, "colores" => $colores]);
