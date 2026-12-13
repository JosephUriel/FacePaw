<?php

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
            : (function_exists('curl_init') && (!empty($config['resend_api_key']) || recuperacion_gmail_clave() !== '')));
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
    if (recuperacion_local()) {
        // XAMPP para Windows. Mailpit recibe el mensaje en esta misma PC.
        ini_set('SMTP', '127.0.0.1');
        ini_set('smtp_port', '1025');
        ini_set('sendmail_from', $config['recovery_from']);
        return @mail($correo, '=?UTF-8?B?' . base64_encode($asunto) . '?=', str_replace("\n", "\r\n", $texto),
            ['From' => 'FacePaw <' . $config['recovery_from'] . '>', 'Content-Type' => 'text/plain; charset=UTF-8']);
    }
    if (empty($config['resend_api_key'])) {
        return recuperacion_enviar_gmail($correo, $asunto, $texto);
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
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1100,
        CURLOPT_TIMEOUT_MS => RECUPERACION_ENVIO_MS,
    ]);
    curl_exec($curl);
    $estado = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    return $estado >= 200 && $estado < 300;
}

function recuperacion_enviar_gmail(string $correo, string $asunto, string $texto): bool
{
    global $config;
    $remitente = $config['recovery_from'];
    $mensaje = implode("\r\n", [
        'Date: ' . gmdate(DATE_RFC2822),
        'From: FacePaw <' . $remitente . '>',
        'To: <' . $correo . '>',
        'Subject: =?UTF-8?B?' . base64_encode($asunto) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@gmail.com>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: quoted-printable',
        '',
        quoted_printable_encode(str_replace("\n", "\r\n", $texto)),
        '',
    ]);
    $archivo = fopen('php://temp', 'w+b');
    fwrite($archivo, $mensaje);
    try {
        $configCurl = [
            CURLOPT_USERNAME => $remitente,
            CURLOPT_PASSWORD => recuperacion_gmail_clave(),
            CURLOPT_MAIL_FROM => '<' . $remitente . '>',
            CURLOPT_MAIL_RCPT => ['<' . $correo . '>'],
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $archivo,
            CURLOPT_INFILESIZE => strlen($mensaje),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT_MS => 2200,
            CURLOPT_USE_SSL => CURLUSESSL_ALL,
        ];
        $protocolos = curl_version()['protocols'];
        $destinos = [];
        if (in_array('smtps', $protocolos, true)) $destinos[] = 'smtps://smtp.gmail.com:465';
        if (in_array('smtp', $protocolos, true)) $destinos[] = 'smtp://smtp.gmail.com:587';
        if (!$destinos) {
            error_log('FacePaw Gmail: cURL no admite SMTP en este servidor.');
            return false;
        }

        $inicio = hrtime(true);
        foreach ($destinos as $i => $destino) {
            rewind($archivo);
            $curl = curl_init($destino);
            $restante = max(1, RECUPERACION_ENVIO_MS - intdiv(hrtime(true) - $inicio, 1_000_000));
            $timeout = $i === 0 && count($destinos) > 1 ? min(3000, $restante) : $restante;
            curl_setopt_array($curl, $configCurl + [CURLOPT_TIMEOUT_MS => $timeout]);
            $ok = curl_exec($curl) !== false;
            $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $error = curl_errno($curl);
            if ($ok && $estado >= 200 && $estado < 300) return true;
            error_log('FacePaw Gmail: puerto=' . (int) parse_url($destino, PHP_URL_PORT) . ', curl=' . $error . ', smtp=' . $estado);
            // Solo cambia de puerto ante un fallo de conexión o TLS antes del envío.
            if ($estado !== 0 || !in_array($error, [1, 5, 6, 7, 28, 35, 60], true)) return false;
        }
        return false;
    } finally {
        fclose($archivo);
    }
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
