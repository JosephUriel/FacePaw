<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/google-auth.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

function google_login_error(string $message, string $destination, bool $linking = false): never
{
    $_SESSION[$linking ? 'google_account_error' : 'google_login_error'] = $message;
    $path = $linking ? 'mi-cuenta.php#cuenta-google' : $destination;
    header('Location: ' . url($path), true, 303);
    exit;
}

$settings = google_oauth_settings();
$googleReady = $settings !== null && google_oauth_web_origin_matches($settings['redirect_uri']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(403);

    $linking = ($_POST['accion'] ?? '') === 'vincular';
    $destination = match ($_POST['destino'] ?? '') {
        'cuenta' => 'ingresar.php?destino=cuenta',
        'veterinaria' => 'ingresar.php?destino=veterinaria',
        default => 'ingresar.php',
    };
    $sessionUser = logged_user();
    if ($linking && !$sessionUser) {
        header('Location: ' . url('ingresar.php?destino=cuenta'), true, 303);
        exit;
    }
    if (!$linking && $sessionUser) {
        header('Location: ' . url($destination === 'ingresar.php?destino=veterinaria' ? 'panel-adopciones.php' : 'mi-cuenta.php'), true, 303);
        exit;
    }
    if (!$settings) {
        google_login_error('El acceso con Google todavía no está configurado.', $destination, $linking);
    }
    if (!$googleReady) {
        google_login_error('El acceso con Google no está disponible en esta dirección.', $destination, $linking);
    }

    $account = null;
    if ($linking) {
        try {
            $query = db()->prepare('SELECT id, correo, password_hash, google_subject FROM usuarios WHERE id = ? AND activo = 1');
            $query->execute([$sessionUser['id']]);
            $account = $query->fetch();
        } catch (PDOException $e) {
            google_login_error('No pudimos iniciar la vinculación con Google.', $destination, true);
        }

        $password = (string) filter_input(INPUT_POST, 'password_google');
        if (!$account || !$account['password_hash'] || !password_verify($password, $account['password_hash'])) {
            google_login_error('Verifica tu contraseña actual para vincular Google.', $destination, true);
        }
        if ($account['google_subject'] !== null) {
            google_login_error('Tu cuenta ya está vinculada a Google.', $destination, true);
        }
    }

    google_oauth_begin($settings, $destination, $account);
}

$flow = $_SESSION['google_oauth_flow'] ?? null;
$state = $_GET['state'] ?? null;
if (!$flow || !is_string($state) || !hash_equals($flow['state'], $state)) {
    google_login_error('El acceso con Google expiró o no es válido. Inténtalo de nuevo.', 'ingresar.php');
}
unset($_SESSION['google_oauth_flow']);

$destination = $flow['destination'];
$linking = $flow['account_id'] !== null;
$activeUserId = logged_user()['id'] ?? null;
if (!$googleReady || $flow['expires'] < time()
    || ($linking ? (int) $activeUserId !== $flow['account_id'] : $activeUserId !== null)) {
    google_login_error('El acceso con Google expiró o cambió tu sesión. Inténtalo de nuevo.', $destination, $linking);
}

$code = $_GET['code'] ?? null;
if (isset($_GET['error']) || !is_string($code) || $code === '' || strlen($code) > 2048) {
    google_login_error('Se canceló el acceso con Google o no pudo completarse.', $destination, $linking);
}

try {
    $identity = google_oauth_identity($settings, $flow, $code);
} catch (RuntimeException $e) {
    google_login_error($e->getMessage(), $destination, $linking);
}

try {
    $pdo = db();
    if ($linking) {
        $query = $pdo->prepare('SELECT correo, password_hash FROM usuarios WHERE id = ? AND activo = 1');
        $query->execute([$flow['account_id']]);
        $account = $query->fetch();
        if (!$account || strcasecmp($account['correo'], $identity['email']) !== 0
            || !$account['password_hash'] || !hash_equals($flow['password_fingerprint'], hash('sha256', $account['password_hash']))) {
            google_login_error('Elige en Google el mismo correo de tu cuenta FacePaw y vuelve a intentarlo.', $destination, true);
        }

        $hash = db_postgres($pdo) ? 'password_hash' : 'BINARY password_hash';
        $update = $pdo->prepare("UPDATE usuarios SET google_subject = ? WHERE id = ? AND activo = 1 AND google_subject IS NULL AND correo = ? AND $hash = ?");
        $update->execute([$identity['subject'], $flow['account_id'], $account['correo'], $account['password_hash']]);
        if ($update->rowCount() !== 1) {
            google_login_error('Tu cuenta cambió durante la vinculación. Inténtalo de nuevo.', $destination, true);
        }
        $_SESSION['google_account_saved'] = true;
        header('Location: ' . url('mi-cuenta.php#cuenta-google'), true, 303);
        exit;
    }

    $query = $pdo->prepare('SELECT * FROM usuarios WHERE google_subject = ?');
    $query->execute([$identity['subject']]);
    $account = $query->fetch();
    if (!$account) {
        try {
            $insert = $pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash, google_subject) VALUES (?, ?, NULL, ?)');
            $insert->execute([$identity['name'], $identity['email'], $identity['subject']]);
        } catch (PDOException $e) {
            if (!db_duplicado($e)) {
                throw $e;
            }
        }
        $query->execute([$identity['subject']]);
        $account = $query->fetch();
        if (!$account) {
            google_login_error('Ese correo ya tiene una cuenta en FacePaw. Inicia sesión con tu contraseña y vincula Google desde Mi cuenta.', $destination);
        }
    }
    if (!(int) $account['activo']) {
        google_login_error('Tu cuenta de FacePaw no está activa.', $destination);
    }
} catch (PDOException $e) {
    $message = $linking && db_duplicado($e)
        ? 'Esa cuenta de Google ya está vinculada a otro perfil.'
        : 'No pudimos completar el acceso con Google. Inténtalo de nuevo.';
    google_login_error($message, $destination, $linking);
}

session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id' => (int) $account['id'],
    'nombre' => $account['nombre'],
    'correo' => $account['correo'],
    'rol' => $account['rol'],
    'version_acceso' => (int) ($account['version_acceso'] ?? 0),
];
header('Location: ' . url(match ($destination) {
    'ingresar.php?destino=cuenta' => 'mi-cuenta.php',
    'ingresar.php?destino=veterinaria' => 'panel-adopciones.php',
    default => 'mis-reportes.php',
}), true, 303);
exit;
