<?php
require "_base.php";
header('Cache-Control: no-store');
$u = usuario_actual($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = json_decode(file_get_contents("php://input"), true) ?: [];
  $nombre = trim((string)($d['nombre'] ?? ''));
  $tel = trim((string)($d['telefono'] ?? ''));

  if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
    out(["error" => "Ingresa tu nombre (mínimo 3 letras)"], 422);
  }
  if ($tel !== '') {
    $dig = preg_replace('/\D/', '', $tel);
    if (strlen($dig) < 9 || strlen($dig) > 15 || strlen($tel) > 25) {
      out(["error" => "Teléfono inválido"], 422);
    }
  }

  $pdo->prepare("UPDATE usuarios SET nombre = ?, telefono = ? WHERE id = ?")
      ->execute([$nombre, $tel !== '' ? $tel : null, $u['id']]);
  out(["ok" => true, "nombre" => $nombre, "telefono" => $tel]);
}

$st = $pdo->prepare("SELECT u.nombre, u.correo, u.telefono, UNIX_TIMESTAMP(u.creado_en) AS desde,
                            v.nombre AS veterinaria
                     FROM usuarios u LEFT JOIN veterinarias v ON v.usuario_id = u.id AND v.activo = 1
                     WHERE u.id = ? AND u.activo = 1");
$st->execute([$u['id']]);
$p = $st->fetch();

$st = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(estado = 'recuperada'), 0) AS recuperadas FROM reportes WHERE usuario_id = ?");
$st->execute([$u['id']]);
$r = $st->fetch();

out([
  "veterinaria" => $p['veterinaria'] ?? null,
  "nombre" => $p['nombre'],
  "correo" => $p['correo'],
  "telefono" => $p['telefono'] ?? '',
  "desde" => (int)$p['desde'],
  "reportes" => (int)$r['total'],
  "recuperadas" => (int)$r['recuperadas'],
]);
