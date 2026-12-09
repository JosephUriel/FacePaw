<?php

// XAMPP usa el router de Apache. Este punto de entrada es para Vercel.
if (getenv('VERCEL') !== '1') {
    http_response_code(404);
    exit;
}

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$raiz = dirname(__DIR__);

if ($ruta === '/') {
    require $raiz . '/index.php';
    return;
}

if (in_array($ruta, ['/google-callback.php', '/analizar.php', '/embedding.php'], true)) {
    require $raiz . $ruta;
    return;
}

if (is_string($ruta) && preg_match('~^/api/([a-z][a-z_]*\.php)$~D', $ruta, $partes)
    && $partes[1] !== basename(__FILE__) && is_file(__DIR__ . '/' . $partes[1])) {
    require __DIR__ . '/' . $partes[1];
    return;
}

require $raiz . '/router.php';
