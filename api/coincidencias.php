<?php
require "_base.php";
require "_coincidencias.php";
$u = usuario_actual($pdo);

// ?recalcular=1 vuelve a comparar mis reportes activos antes de listar
if (!empty($_GET['recalcular'])) {
  $st = $pdo->prepare("SELECT id FROM reportes WHERE usuario_id = ? AND estado = 'activo' ORDER BY creado_en DESC LIMIT 15");
  $st->execute([$u['id']]);
  foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $rid) {
    try { buscar_coincidencias($pdo, (int)$rid); } catch (Throwable $e) {}
  }
}

function cols($a) {
  return "$a.id AS {$a}_id, $a.tipo AS {$a}_tipo, $a.nombre AS {$a}_nombre,
    $a.especie AS {$a}_especie, $a.color AS {$a}_color, $a.descripcion AS {$a}_descripcion,
    $a.latitud AS {$a}_latitud, $a.longitud AS {$a}_longitud,
    $a.direccion_referencia AS {$a}_direccion_referencia,
    $a.contacto_nombre AS {$a}_contacto_nombre, $a.contacto_telefono AS {$a}_contacto_telefono,
    $a.estado AS {$a}_estado, $a.usuario_id AS {$a}_usuario_id,
    (SELECT archivo FROM fotos WHERE reporte_id = $a.id ORDER BY id LIMIT 1) AS {$a}_foto";
}

$sql = "SELECT c.id AS coincidencia_id, c.similitud, c.estado AS estado_coincidencia, " . cols('p') . ", " . cols('e') . "
  FROM coincidencias c
  JOIN reportes p ON p.id = c.reporte_perdido_id
  JOIN reportes e ON e.id = c.reporte_encontrado_id
  WHERE (p.usuario_id = ? OR e.usuario_id = ?)
    AND c.estado <> 'descartada' AND p.estado = 'activo' AND e.estado = 'activo'
  ORDER BY c.similitud DESC LIMIT 50";
$st = $pdo->prepare($sql);
$st->execute([$u['id'], $u['id']]);
$rows = $st->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

function armar(array $row, string $a, string $base): array {
  $f = $row[$a . '_foto'] ?? '';
  return [
    'id' => $row[$a . '_id'],
    'tipo' => $row[$a . '_tipo'],
    'nombre' => $row[$a . '_nombre'],
    'especie' => $row[$a . '_especie'],
    'color' => $row[$a . '_color'],
    'descripcion' => $row[$a . '_descripcion'],
    'latitud' => $row[$a . '_latitud'],
    'longitud' => $row[$a . '_longitud'],
    'direccion_referencia' => $row[$a . '_direccion_referencia'],
    'contacto_nombre' => $row[$a . '_contacto_nombre'],
    'contacto_telefono' => $row[$a . '_contacto_telefono'],
    'estado' => $row[$a . '_estado'],
    'foto_url' => ($f && strpos($f, 'uploads/') === 0) ? "$base/$f" : null,
  ];
}

$out = [];
foreach ($rows as $row) {
  $miaEsP = (int)$row['p_usuario_id'] === (int)$u['id'];
  $out[] = [
    'id' => $row['coincidencia_id'],
    'similitud' => $row['similitud'],
    'estado' => $row['estado_coincidencia'],
    'mio' => armar($row, $miaEsP ? 'p' : 'e', $base),
    'otro' => armar($row, $miaEsP ? 'e' : 'p', $base),
  ];
}
out($out);