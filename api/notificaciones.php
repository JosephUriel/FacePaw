<?php
require "_base.php";
$u = usuario_actual($pdo);

$st = $pdo->prepare("SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0");
$st->execute([$u['id']]);
$noLeidas = (int)$st->fetchColumn();

// ?conteo=1 devuelve solo el número (para el globito rojo de la campana)
if (!empty($_GET['conteo'])) out(["no_leidas" => $noLeidas]);

$st = $pdo->prepare("SELECT n.id, n.tipo, n.titulo, n.mensaje, n.leida, n.reporte_id,
    UNIX_TIMESTAMP(n.creado_en) AS ts,
    (SELECT archivo FROM fotos f WHERE f.reporte_id = n.reporte_id ORDER BY f.id LIMIT 1) AS foto
  FROM notificaciones n
  WHERE n.usuario_id = ?
  ORDER BY n.creado_en DESC, n.id DESC
  LIMIT 50");
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

foreach ($rows as &$r) {
  $f = $r['foto'] ?? '';
  $r['foto_url'] = ($f && strpos($f, 'uploads/') === 0) ? "$base/$f" : null;
  unset($r['foto']);
}
unset($r);

out(["no_leidas" => $noLeidas, "items" => $rows]);