<?php

require_once __DIR__ . '/recuperacion-correo.php';

const RECUPERACION_VIGENCIA = 900;
const RECUPERACION_ENVIO_MS = 7000;

function recuperacion_base(): ?string
{
    global $config;
    $base = rtrim((string) ($config['recovery_base_url'] ?? $config['public_base_url'] ?? ''), '/');
    $partes = parse_url($base);
    if (!$partes || !isset($partes['host']) || isset($partes['user']) || isset($partes['pass'])
        || isset($partes['query']) || isset($partes['fragment'])) return null;
    if (($partes['scheme'] ?? '') === 'https') return $base;
    return recuperacion_local() && ($partes['scheme'] ?? '') === 'http'
        && in_array($partes['host'], ['localhost', '127.0.0.1', '[::1]'], true) ? $base : null;
}

function recuperacion_local(): bool
{
    global $config;
    return getenv('VERCEL') !== '1' && !empty($config['recovery_local_key'])
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function recuperacion_disponible(): bool
{
    global $config;
    return recuperacion_base() !== null && filter_var($config['recovery_from'] ?? '', FILTER_VALIDATE_EMAIL)
        && (recuperacion_local() ? (function_exists('mail') && !ini_get('sendmail_path'))
            : (!empty($config['resend_api_key']) ? function_exists('curl_init')
                : (recuperacion_gmail_clave() !== '' && in_array('tls', stream_get_transports(), true))));
}

function recuperacion_gmail_clave(): string
{
    global $config;
    $clave = preg_replace('/\s+/', '', (string) ($config['gmail_app_password'] ?? ''));
    return preg_match('/^[A-Za-z0-9]{16}$/D', $clave) && str_ends_with(strtolower((string) ($config['recovery_from'] ?? '')), '@gmail.com')
        ? $clave : '';
}

function recuperacion_huella(array $cuenta): string
{
    return hash('sha256', $cuenta['correo'] . "\0" . $cuenta['password_hash']);
}

function recuperacion_limite(PDO $pdo, string $clave, int $maximo): bool
{
    global $config;
    $intervalo = intdiv(time(), RECUPERACION_VIGENCIA);
    $secreto = recuperacion_local() ? $config['recovery_local_key'] : (($config['resend_api_key'] ?? '') ?: recuperacion_gmail_clave());
    $origen = hash_hmac('sha256', $clave, $secreto);
    $conflicto = db_postgres($pdo)
        ? 'ON CONFLICT (origen, intervalo) DO UPDATE SET intentos = recuperacion_cuotas.intentos + 1'
        : 'ON DUPLICATE KEY UPDATE intentos = intentos + 1';
    $pdo->prepare('INSERT INTO recuperacion_cuotas (origen, intervalo) VALUES (?, ?) ' . $conflicto)
        ->execute([$origen, $intervalo]);
    $consulta = $pdo->prepare('SELECT intentos FROM recuperacion_cuotas WHERE origen = ? AND intervalo = ?');
    $consulta->execute([$origen, $intervalo]);
    $permitido = (int) $consulta->fetchColumn() <= $maximo;
    if (random_int(1, 100) === 1) {
        $pdo->prepare('DELETE FROM recuperacion_cuotas WHERE intervalo < ?')->execute([$intervalo - 4]);
    }
    return $permitido;
}

function recuperacion_enviar(string $correo, string $enlace): bool
{
    global $config;
    $texto = tr('Abre este enlace para elegir una nueva contraseña. Vence en 15 minutos y se puede usar una sola vez.') . "\n\n"
        . $enlace . "\n\n" . tr('Si no solicitaste este cambio, puedes ignorar el mensaje.');
    $asunto = tr('Restablece tu contraseña de FacePaw');
    $html = recuperacion_correo_html($enlace);
    if (recuperacion_local()) {
        // XAMPP para Windows. Mailpit recibe el mensaje en esta misma PC.
        ini_set('SMTP', '127.0.0.1');
        ini_set('smtp_port', '1025');
        ini_set('sendmail_from', $config['recovery_from']);
        [$tipo, $cuerpo] = recuperacion_correo_mime($texto, $html);
        return @mail($correo, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, [
            'From' => 'FacePaw <' . $config['recovery_from'] . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => $tipo,
        ]);
    }
    if (empty($config['resend_api_key'])) {
        return recuperacion_enviar_gmail($correo, $asunto, $texto, $html);
    }
    $curl = curl_init('https://api.resend.com/emails');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $config['resend_api_key'], 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'from' => 'FacePaw <' . $config['recovery_from'] . '>',
            'to' => [$correo],
            'subject' => $asunto,
            'text' => $texto,
            'html' => $html,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1100,
        CURLOPT_TIMEOUT_MS => RECUPERACION_ENVIO_MS,
    ]);
    curl_exec($curl);
    $estado = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    return $estado >= 200 && $estado < 300;
}

function recuperacion_enviar_gmail(string $correo, string $asunto, string $texto, string $html): bool
{
    global $config;
    $remitente = $config['recovery_from'];
    [$tipo, $cuerpo] = recuperacion_correo_mime($texto, $html);
    $mensaje = implode("\r\n", [
        'Date: ' . gmdate(DATE_RFC2822),
        'From: FacePaw <' . $remitente . '>',
        'To: <' . $correo . '>',
        'Subject: =?UTF-8?B?' . base64_encode($asunto) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@facepaw.vercel.app>',
        'MIME-Version: 1.0',
        'Content-Type: ' . $tipo,
        '',
        $cuerpo,
    ]);
    $limite = hrtime(true) + RECUPERACION_ENVIO_MS * 1_000_000;
    $contexto = stream_context_create(['ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'peer_name' => 'smtp.gmail.com',
    ]]);
    $conexion = @stream_socket_client('tls://smtp.gmail.com:465', $codigo, $detalle, 3, STREAM_CLIENT_CONNECT, $contexto);
    if ($conexion === false) {
        error_log('FacePaw Gmail: fallo de conexión TLS, código=' . (int) $codigo);
        return false;
    }
    try {
        return recuperacion_smtp_enviar($conexion, $remitente, recuperacion_gmail_clave(), $correo, $mensaje, $limite);
    } finally {
        fclose($conexion);
    }
}

function recuperacion_smtp_enviar($conexion, string $remitente, string $clave, string $correo, string $mensaje, int $limite): bool
{
    $datos = preg_replace('/^\./m', '..', $mensaje) . '.';
    $pasos = [
        ['saludo', null, [220]],
        ['ehlo', 'EHLO facepaw.vercel.app', [250]],
        ['inicio de autenticación', 'AUTH LOGIN', [334]],
        ['usuario', base64_encode($remitente), [334]],
        ['autenticación', base64_encode($clave), [235]],
        ['remitente', 'MAIL FROM:<' . $remitente . '>', [250]],
        ['destinatario', 'RCPT TO:<' . $correo . '>', [250, 251]],
        ['datos', 'DATA', [354]],
        ['entrega', $datos, [250]],
    ];
    foreach ($pasos as [$fase, $comando, $esperados]) {
        $enviado = $comando === null || recuperacion_smtp_escribir($conexion, $comando . "\r\n", $limite);
        $codigo = $enviado ? recuperacion_smtp_leer($conexion, $limite) : null;
        if (!in_array($codigo, $esperados, true)) {
            error_log('FacePaw Gmail: fallo en ' . $fase . ', SMTP=' . ($codigo ?? 'sin respuesta'));
            return false;
        }
    }
    error_log('FacePaw Gmail: mensaje aceptado por Gmail.');
    return true;
}

function recuperacion_smtp_timeout($conexion, int $limite): bool
{
    $restante = intdiv($limite - hrtime(true), 1000);
    return $restante > 0 && stream_set_timeout($conexion, intdiv($restante, 1_000_000), $restante % 1_000_000);
}

function recuperacion_smtp_escribir($conexion, string $datos, int $limite): bool
{
    while ($datos !== '') {
        if (!recuperacion_smtp_timeout($conexion, $limite)) return false;
        $escrito = @fwrite($conexion, $datos);
        if (!$escrito) return false;
        $datos = substr($datos, $escrito);
    }
    return true;
}

function recuperacion_smtp_leer($conexion, int $limite): ?int
{
    $codigo = null;
    for ($i = 0; $i < 40 && recuperacion_smtp_timeout($conexion, $limite); $i++) {
        $linea = @fgets($conexion, 1024);
        if ($linea === false || !str_ends_with($linea, "\r\n")
            || !preg_match('/^(\d{3})([ -]|\r\n)/', $linea, $partes)) return null;
        $actual = (int) $partes[1];
        if ($codigo !== null && $codigo !== $actual) return null;
        if ($partes[2] !== '-') return $actual;
        $codigo = $actual;
    }
    return null;
}

function recuperacion_solicitar(PDO $pdo, string $correo, bool $veterinaria): void
{
    $ahora = time();
    $pdo->beginTransaction();
    try {
        $cuenta = $pdo->prepare('SELECT id, correo, password_hash FROM usuarios WHERE correo = ? AND activo = 1 FOR UPDATE');
        $cuenta->execute([$correo]);
        $usuario = $cuenta->fetch();
        if (!$usuario) {
            $pdo->commit();
            return;
        }
        $previa = $pdo->prepare('SELECT solicitado_en FROM recuperaciones WHERE usuario_id = ?');
        $previa->execute([$usuario['id']]);
        if ((int) $previa->fetchColumn() > $ahora - 90) {
            $pdo->commit();
            return;
        }
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $pdo->prepare('DELETE FROM recuperaciones WHERE usuario_id = ?')->execute([$usuario['id']]);
        $pdo->prepare('INSERT INTO recuperaciones (usuario_id, token_hash, cuenta_hash, solicitado_en, vence_en) VALUES (?, ?, ?, ?, ?)')
            ->execute([$usuario['id'], $hash, recuperacion_huella($usuario), $ahora, $ahora + RECUPERACION_VIGENCIA]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    $enlace = recuperacion_base() . '/' . ruta_publica('restablecer-contrasena.php?token=' . $token
        . ($veterinaria ? '&destino=veterinaria' : ''));
    if (!recuperacion_enviar($usuario['correo'], $enlace)) {
        $pdo->prepare('UPDATE recuperaciones SET vence_en = 0 WHERE token_hash = ?')->execute([$hash]);
        error_log('FacePaw: el proveedor de correo rechazó el envío de recuperación.');
    }
}

function recuperacion_validar(PDO $pdo, string $hash): bool
{
    $consulta = $pdo->prepare('SELECT r.cuenta_hash, u.correo, u.password_hash FROM recuperaciones r
        JOIN usuarios u ON u.id = r.usuario_id AND u.activo = 1 WHERE r.token_hash = ? AND r.vence_en > ?');
    $consulta->execute([$hash, time()]);
    $cuenta = $consulta->fetch();
    return $cuenta && hash_equals($cuenta['cuenta_hash'], recuperacion_huella($cuenta));
}

function recuperacion_cambiar(PDO $pdo, string $hash, string $password): bool
{
    $id = $pdo->prepare('SELECT usuario_id FROM recuperaciones WHERE token_hash = ? AND vence_en > ?');
    $id->execute([$hash, time()]);
    $usuario = $id->fetchColumn();
    if (!$usuario) return false;
    $nuevoHash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        // Ambas operaciones bloquean primero la cuenta, luego consultan el mismo enlace.
        $bloqueo = $pdo->prepare('SELECT id FROM usuarios WHERE id = ? AND activo = 1 FOR UPDATE');
        $bloqueo->execute([$usuario]);
        if (!$bloqueo->fetchColumn() || !recuperacion_validar($pdo, $hash)) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE usuarios SET password_hash = ?, api_token = NULL, version_acceso = version_acceso + 1 WHERE id = ?')
            ->execute([$nuevoHash, $usuario]);
        $pdo->prepare('DELETE FROM recuperaciones WHERE token_hash = ?')->execute([$hash]);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
