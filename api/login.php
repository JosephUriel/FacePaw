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
$pdo->prepare("UPDATE usuarios SET api_token=? WHERE id=?")->execute([$token, $u['id']]);

out([
  "token" => $token,
  "usuario" => ["id" => $u['id'], "nombre" => $u['nombre'], "rol" => $u['rol']]
]);