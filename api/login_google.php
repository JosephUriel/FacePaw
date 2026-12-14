<?php

declare(strict_types=1);

use Google\Auth\AccessToken;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;

require __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/google-auth.php';

header('Cache-Control: no-store');
if (empty($_SERVER['HTTPS']) || strtolower($_SERVER['HTTPS']) === 'off') {
    out(['error' => 'El acceso con Google requiere HTTPS.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    out(['error' => 'Método no permitido.'], 405);
}

// Android verifica el ID token con el cliente web, sin necesitar su secreto ni su URL de retorno.
$clientId = trim((string) ($config['google_client_id'] ?? ''));
if ($clientId === '') {
    $clientId = google_oauth_settings()['client_id'] ?? '';
}
$autoload = __DIR__ . '/../app/google-mobile/vendor/autoload.php';
if ($clientId === '' || !is_file($autoload)) {
    out(['error' => 'El acceso con Google aún no está configurado en FacePaw.'], 503);
}
require_once $autoload;
if (!class_exists(AccessToken::class)) {
    out(['error' => 'El acceso con Google aún no está configurado en FacePaw.'], 503);
}

if ($method === 'GET') {
    out(['client_id' => $clientId]);
}

$data = json_decode(file_get_contents('php://input', false, null, 0, 8193), true);
$token = $data['id_token'] ?? null;
if (!is_string($token) || strlen($token) > 8192 ||
    !preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', $token)) {
    out(['error' => 'La identidad de Google falta o es inválida.'], 400);
}

try {
    $handler = HttpHandlerFactory::build(new Client(['connect_timeout' => 4, 'timeout' => 8]));
    $claims = (new AccessToken($handler))->verify($token, ['audience' => $clientId]);
} catch (Throwable $e) {
    out(['error' => 'No pudimos verificar tu acceso con Google. Inténtalo otra vez.'], 503);
}

$subject = $claims['sub'] ?? null;
$email = $claims['email'] ?? null;
if (!$claims || ($claims['aud'] ?? null) !== $clientId ||
    !in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true) ||
    !is_int($claims['exp'] ?? null) || $claims['exp'] <= time() ||
    !is_string($subject) || !preg_match('/^[\x21-\x7e]{1,255}$/D', $subject) ||
    !is_string($email) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !in_array($claims['email_verified'] ?? null, [true, 'true'], true)) {
    out(['error' => 'No pudimos confirmar tu identidad o tu correo con Google.'], 401);
}

try {
    $query = $pdo->prepare('SELECT id, nombre, correo, rol, activo FROM usuarios WHERE google_subject = ?');
    $query->execute([$subject]);
    $account = $query->fetch();

    if (!$account) {
        $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
        preg_match('/^.{0,120}/us', $name, $matches);
        $name = ($matches[0] ?? '') ?: strstr($email, '@', true);
        try {
            $insert = $pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash, google_subject) VALUES (?, ?, NULL, ?)');
            $insert->execute([$name, $email, $subject]);
        } catch (PDOException $e) {
            if (!db_duplicado($e)) {
                throw $e;
            }
        }

        $query->execute([$subject]);
        $account = $query->fetch();
        if (!$account) {
            out(['error' => 'Ese correo ya tiene una cuenta. Vincula Google desde Mi cuenta en la web de FacePaw.'], 409);
        }
    }

    if (!(int) $account['activo']) {
        out(['error' => 'Tu cuenta de FacePaw no está activa.'], 403);
    }
    $sessionToken = bin2hex(random_bytes(32));
    $update = $pdo->prepare('UPDATE usuarios SET api_token = ? WHERE id = ? AND activo = 1');
    $update->execute([$sessionToken, $account['id']]);
    if ($update->rowCount() !== 1) {
        out(['error' => 'Tu cuenta de FacePaw no está activa.'], 403);
    }
} catch (Throwable $e) {
    out(['error' => 'No pudimos completar el acceso a FacePaw. Inténtalo otra vez.'], 500);
}

out([
    'token' => $sessionToken,
    'usuario' => [
        'id' => (int) $account['id'],
        'nombre' => $account['nombre'],
        'correo' => $account['correo'],
        'rol' => $account['rol'],
    ],
]);
