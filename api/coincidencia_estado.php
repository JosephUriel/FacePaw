<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true);

$id = (int)($d['id'] ?? 0);
$estado = $d['estado'] ?? '';
if (!in_array($estado, ['pendiente', 'confirmada', 'descartada'])) {
  out(["error" => "Estado inválido"], 422);
}

$st = $pdo->prepare("SELECT c.id FROM coincidencias c
  JOIN reportes p ON p.id = c.reporte_perdido_id
  JOIN reportes e ON e.id = c.reporte_encontrado_id
  WHERE c.id = ? AND (p.usuario_id = ? OR e.usuario_id = ?)");
$st->execute([$id, $u['id'], $u['id']]);
if (!$st->fetch()) out(["error" => "Coincidencia no encontrada"], 404);

$pdo->prepare("UPDATE coincidencias SET estado = ? WHERE id = ?")->execute([$estado, $id]);
out(["ok" => true]);