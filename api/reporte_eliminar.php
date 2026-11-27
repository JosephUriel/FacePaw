<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true);
$id = (int)($d['id'] ?? 0);

$st = $pdo->prepare("SELECT id FROM reportes WHERE id = ? AND usuario_id = ?");
$st->execute([$id, $u['id']]);
if (!$st->fetch()) out(["error" => "Reporte no encontrado"], 404);

$f = $pdo->prepare("SELECT archivo FROM fotos WHERE reporte_id = ?");
$f->execute([$id]);
$archivos = $f->fetchAll(PDO::FETCH_COLUMN);

// fotos, coincidencias y denuncias se borran solas (ON DELETE CASCADE)
$pdo->prepare("DELETE FROM reportes WHERE id = ?")->execute([$id]);

foreach ($archivos as $a) {
  if (strpos($a, 'uploads/mascotas/') === 0 && strpos($a, '..') === false) {
    $ruta = __DIR__ . '/../' . $a;
    if (is_file($ruta)) @unlink($ruta);
  }
}
out(["ok" => true]);
