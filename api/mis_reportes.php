<?php
require "_base.php";
$u = usuario_actual($pdo);

$st = $pdo->prepare("SELECT r.id, r.tipo, r.nombre, r.especie, r.color, r.patron, r.descripcion,
               r.fecha_evento, r.latitud, r.longitud, r.direccion_referencia,
               r.contacto_nombre, r.contacto_telefono, r.estado,
               (SELECT archivo FROM fotos f WHERE f.reporte_id = r.id ORDER BY f.id LIMIT 1) AS foto
        FROM reportes r
        WHERE r.usuario_id = ?
        ORDER BY r.creado_en DESC");
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

foreach ($rows as &$r) {
  $f = $r['foto'] ?? '';
  $r['foto_url'] = ($f && strpos($f, 'uploads/') === 0) ? "$base/$f" : null;
}
unset($r);

out($rows);