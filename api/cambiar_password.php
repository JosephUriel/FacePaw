<?php
require "_base.php";
$u = usuario_actual($pdo);
$d = json_decode(file_get_contents("php://input"), true) ?: [];
$actual = (string)($d['actual'] ?? '');
$nueva = (string)($d['nueva'] ?? '');

$st = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id = ?");
$st->execute([$u['id']]);
$hash = $st->fetchColumn();

if (!$hash || !password_verify($actual, $hash)) {
  out(["error" => "La contraseña actual es incorrecta"], 403);
}
if (strlen($nueva) < 8 || !preg_match('/[A-Za-z]/', $nueva) || !preg_match('/\d/', $nueva)) {
  out(["error" => "La nueva contraseña debe tener al menos 8 caracteres, con letras y números"], 422);
}
if (password_verify($nueva, $hash)) {
  out(["error" => "La nueva contraseña debe ser distinta a la actual"], 422);
}

$token = bin2hex(random_bytes(32));
$column = db_postgres($pdo) ? 'password_hash' : 'BINARY password_hash';
$update = $pdo->prepare("UPDATE usuarios SET password_hash = ?, api_token = ? WHERE id = ? AND activo = 1 AND $column = ?");
$update->execute([password_hash($nueva, PASSWORD_DEFAULT), $token, $u['id'], $hash]);
if ($update->rowCount() !== 1) out(["error" => "Vuelve a iniciar sesión"], 401);

out(["ok" => true, "token" => $token]);
