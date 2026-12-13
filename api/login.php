<?php
require "_base.php";
$d = json_decode(file_get_contents("php://input"), true);

$st = $pdo->prepare("SELECT * FROM usuarios WHERE correo=? AND activo=1");
$st->execute([$d['correo'] ?? '']);
$u = $st->fetch();

if (!$u || !$u['password_hash'] || !password_verify($d['password'] ?? '', $u['password_hash'])) {
  out(["error" => "Correo o contraseña incorrectos"], 401);
}

$token = bin2hex(random_bytes(32));
$column = db_postgres($pdo) ? 'password_hash' : 'BINARY password_hash';
$update = $pdo->prepare("UPDATE usuarios SET api_token=? WHERE id=? AND activo=1 AND $column=?");
$update->execute([$token, $u['id'], $u['password_hash']]);
if ($update->rowCount() !== 1) out(["error" => "Correo o contraseña incorrectos"], 401);

out([
  "token" => $token,
  "usuario" => ["id" => $u['id'], "nombre" => $u['nombre'], "rol" => $u['rol']]
]);
