<?php
require "_base.php";
usuario_actual($pdo);

$sql = "SELECT r.id, r.tipo, r.nombre, r.especie, r.color, r.patron, r.descripcion,
               r.fecha_evento, r.latitud, r.longitud, r.direccion_referencia,
               r.contacto_nombre, r.contacto_telefono, r.estado,
               (SELECT archivo FROM fotos f WHERE f.reporte_id = r.id ORDER BY f.id LIMIT 1) AS foto
        FROM reportes r
        WHERE r.estado = 'activo'";
$p = [];
foreach (['tipo', 'especie', 'color'] as $campo) {
  if (!empty($_GET[$campo])) {
    $sql .= " AND r.$campo = ?";
    $p[] = $_GET[$campo];
  }
}
if (!empty($_GET['id'])) {
  $sql .= " AND r.id = ?";
  $p[] = (int)$_GET['id'];
}
$sql .= " ORDER BY r.creado_en DESC LIMIT 100";

$st = $pdo->prepare($sql);
$st->execute($p);
$rows = $st->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

foreach ($rows as &$r) {
  $f = $r['foto'] ?? '';
  $r['foto_url'] = ($f && strpos($f, 'uploads/') === 0) ? "$base/$f" : null;
}
unset($r);

out($rows);