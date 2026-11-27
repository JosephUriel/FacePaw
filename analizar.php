<?php
require_once __DIR__ . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Método no permitido'], 405);
}

if (empty($_FILES['foto']) || !valid_image($_FILES['foto'])) {
    json_out(['ok' => false, 'error' => 'Sube una imagen válida de máximo 8 MB.'], 422);
}

$localColor = dominant_pet_color($_FILES['foto']['tmp_name']);
$attrs = [
    'especie' => ['valor' => '', 'confianza' => 0.0],
    'color' => ['valor' => $localColor['valor'], 'confianza' => $localColor['confianza']],
    'patron' => ['valor' => '', 'confianza' => 0.0],
    'pelo' => ['valor' => '', 'confianza' => 0.0],
    'orejas' => ['valor' => '', 'confianza' => 0.0],
    'colores_dominantes' => [$localColor['valor'], $localColor['hex']]
];
$aiUsed = false;

try {
    global $config;
    $base = rtrim($config['ai_url'] ?? '', '/');

    if ($base !== '') {
        $mime = getimagesize($_FILES['foto']['tmp_name'])['mime'] ?? 'image/jpeg';
        $resp = false;
        $status = 0;

        if (function_exists('curl_init')) {
            $headers = [];
            if (!empty($config['ai_api_key'])) {
                $headers[] = 'Authorization: Bearer ' . $config['ai_api_key'];
            }
            $ch = curl_init($base . '/atributos');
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
        } else {
            $boundary = '----Tupoint' . bin2hex(random_bytes(8));
            $bytes = file_get_contents($_FILES['foto']['tmp_name']);
            $body = "--$boundary\r\nContent-Disposition: form-data; name=\"file\"; filename=\"foto.jpg\"\r\nContent-Type: $mime\r\n\r\n$bytes\r\n--$boundary--\r\n";
            $headers = "Content-Type: multipart/form-data; boundary=$boundary\r\n";
            if (!empty($config['ai_api_key'])) $headers .= 'Authorization: Bearer ' . $config['ai_api_key'] . "\r\n";

            $ctx = stream_context_create(['http' => [
                'method' => 'POST', 'header' => $headers, 'content' => $body,
                'timeout' => 60, 'ignore_errors' => true
            ]]);
            $resp = @file_get_contents($base . '/atributos', false, $ctx);
            $status = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 0;
        }

        if ($resp !== false && $status >= 200 && $status < 300) {
            $decoded = json_decode($resp, true);
            if (is_array($decoded) && isset($decoded['especie'], $decoded['color'])) {
                $attrs = $decoded;
                $aiUsed = true;
            }
        }
    }
} catch (Throwable $e) {
}

if (!$aiUsed && !empty($localColor['valor']) && (
    $localColor['confianza'] >= 0.46 ||
    empty($attrs['color']['valor']) ||
    ($attrs['color']['valor'] === 'Marrón' && in_array($localColor['valor'], ['Blanco', 'Crema'], true))
)) {
    $attrs['color'] = ['valor' => $localColor['valor'], 'confianza' => $localColor['confianza']];
    $attrs['colores_dominantes'] = [$localColor['valor'], $localColor['hex']];
}

foreach (['especie', 'color', 'patron', 'pelo', 'orejas'] as $k) {
    $v = $attrs[$k] ?? null;
    if (is_array($v) && isset($v['confianza']) && $v['confianza'] < 0.20) {
        $attrs[$k]['valor'] = '';
    }
}

json_out([
    'ok' => true,
    'modo' => $aiUsed ? 'ia' : 'local',
    'atributos' => $attrs,
    'mensaje' => $aiUsed
        ? 'Análisis con IA listo. Las características son sugerencias; revísalas antes de publicar.'
        : (!empty($config['ai_url'])
            ? 'No se pudo conectar con el servicio Python de IA. Inicia ia-service y vuelve a intentarlo; puedes completar los campos manualmente.'
            : ($localColor['valor'] !== '' ? 'Solo se pudo estimar el color con el análisis local; completa y revisa los demás datos manualmente.' : 'No se pudo detectar características automáticamente. Inicia el servicio Python de IA o completa los campos manualmente.')),
    'embedding_disponible' => false
]);
