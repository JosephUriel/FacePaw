<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true) ?: [];

const DENUNCIAS_PARA_OCULTAR = 3;

$reporteId = (int)($d['reporte_id'] ?? 0);
$motivo = trim((string)($d['motivo'] ?? ''));
if (mb_strlen($motivo) < 3) out(["error" => "Indica el motivo de la denuncia"], 422);
$motivo = mb_substr($motivo, 0, 1500);

$st = $pdo->prepare("SELECT usuario_id, estado FROM reportes WHERE id = ?");
$st->execute([$reporteId]);
$r = $st->fetch();
if (!$r) out(["error" => "Reporte no encontrado"], 404);
if ((int)$r['usuario_id'] === (int)$u['id']) {
  out(["error" => "No puedes denunciar tu propio reporte"], 403);
}

$st = $pdo->prepare("SELECT id FROM denuncias WHERE reporte_id = ? AND usuario_id = ?");
$st->execute([$reporteId, $u['id']]);
if ($st->fetch()) out(["error" => "Ya denunciaste este reporte"], 409);

$pdo->prepare("INSERT INTO denuncias (reporte_id, usuario_id, motivo) VALUES (?,?,?)")
    ->execute([$reporteId, $u['id'], $motivo]);

$st = $pdo->prepare("SELECT COUNT(DISTINCT usuario_id) FROM denuncias WHERE reporte_id = ?");
$st->execute([$reporteId]);
$total = (int)$st->fetchColumn();

$oculto = false;
if ($total >= DENUNCIAS_PARA_OCULTAR && $r['estado'] === 'activo') {
  $pdo->prepare("UPDATE reportes SET estado = 'oculto' WHERE id = ? AND estado = 'activo'")
      ->execute([$reporteId]);
  $oculto = true;
}

out(["ok" => true, "oculto" => $oculto]);