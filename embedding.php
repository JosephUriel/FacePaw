<?php
require_once __DIR__ . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Método no permitido'], 405);
}

if (empty($_FILES['foto']) || !valid_image($_FILES['foto'])) {
    json_out(['ok' => false, 'error' => 'Imagen inválida'], 422);
}

try {
    $base = rtrim($config['ai_url'] ?? '', '/');

    if ($base !== '') {
        $mime = getimagesize($_FILES['foto']['tmp_name'])['mime'] ?? 'image/jpeg';
        if (function_exists('curl_init')) {
            $headers = [];
            if (!empty($config['ai_api_key'])) $headers[] = 'Authorization: Bearer ' . $config['ai_api_key'];
            $ch = curl_init($base . '/embedding');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => ['file' => new CURLFile($_FILES['foto']['tmp_name'], $mime, 'foto.jpg')],
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 60
            ]);
            $resp = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $v = $resp !== false ? json_decode($resp, true) : null;

            if ($status >= 200 && $status < 300 && is_array($v) && isset($v['embedding']) && count($v['embedding']) === 512) {
                json_out(['ok' => true, 'modo' => 'ia', 'embedding' => $v['embedding']]);
            }
        }
    }
} catch (Throwable $e) {
}

json_out(['ok' => false, 'error' => 'No se pudo generar el embedding. Inicia el servicio Python de IA e inténtalo de nuevo.'], 503);
