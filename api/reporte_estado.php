<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true);

$id = (int)($d['id'] ?? 0);
$estado = $d['estado'] ?? '';
if (!in_array($estado, ['activo', 'recuperada', 'cerrado'])) {
  out(["error" => "Estado inválido"], 422);
}

$st = $pdo->prepare("SELECT estado FROM reportes WHERE id = ? AND usuario_id = ?");
$st->execute([$id, $u['id']]);
$r = $st->fetch();
if (!$r) out(["error" => "Reporte no encontrado"], 404);
if ($r['estado'] === 'oculto') {
  out(["error" => "Este reporte fue ocultado por moderación"], 403);
}

$pdo->prepare("UPDATE reportes SET estado = ? WHERE id = ?")->execute([$estado, $id]);
out(["ok" => true]);