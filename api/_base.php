<?php
require_once __DIR__ . '/../app/bootstrap.php';

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

try {
  $pdo = db();
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => 'No se pudo conectar con la base de datos.']);
  exit;
}

function out($data, $code = 200) {
  http_response_code($code);
  echo json_encode($data);
  exit;
}

function usuario_actual($pdo) {
  $h = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '';

  if ($h === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $k => $v) {
      if (strtolower($k) === 'authorization') { $h = $v; break; }
    }
  }

  if (!preg_match('/Bearer\s+(\S+)/', $h, $m)) out(["error" => "No autorizado"], 401);

  $st = $pdo->prepare("SELECT id, nombre, correo, rol FROM usuarios WHERE api_token=? AND activo=1");
  $st->execute([$m[1]]);
  $u = $st->fetch();
  if (!$u) out(["error" => "Token inválido"], 401);
  return $u;
}
