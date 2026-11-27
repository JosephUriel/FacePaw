<?php
require "_base.php";
$d = json_decode(file_get_contents("php://input"), true) ?: [];

$nombre = trim((string)($d['nombre'] ?? ''));
$correo = strtolower(trim((string)($d['correo'] ?? '')));
$pass   = (string)($d['password'] ?? '');

if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
  out(["error" => "Ingresa tu nombre (mínimo 3 letras)"], 422);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 190) {
  out(["error" => "Ingresa un correo válido"], 422);
}
if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
  out(["error" => "La contraseña debe tener al menos 8 caracteres, con letras y números"], 422);
}

$st = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
$st->execute([$correo]);
if ($st->fetch()) out(["error" => "Este correo ya está registrado"], 409);

try {
  $pdo->prepare("INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?,?,?)")
      ->execute([$nombre, $correo, password_hash($pass, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
  out(["error" => "Este correo ya está registrado"], 409);
}
$id = (int)$pdo->lastInsertId();

// Iniciar sesión automáticamente
$token = bin2hex(random_bytes(32));
$pdo->prepare("UPDATE usuarios SET api_token = ? WHERE id = ?")->execute([$token, $id]);

out([
  "ok" => true,
  "token" => $token,
  "usuario" => ["id" => $id, "nombre" => $nombre, "rol" => "usuario"],
]);