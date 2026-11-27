<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true);

if (!empty($d['todas'])) {
  $pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE usuario_id = ? AND leida = 0")
      ->execute([$u['id']]);
} else {
  $pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?")
      ->execute([(int)($d['id'] ?? 0), $u['id']]);
}
out(["ok" => true]);