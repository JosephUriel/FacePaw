<?php

const IDIOMAS = ['es' => 'Español', 'en' => 'English', 'pt' => 'Português'];

function idioma(): string
{
    $preferencia = $_COOKIE['facepaw_idioma'] ?? '';
    return is_string($preferencia) && isset(IDIOMAS[$preferencia]) ? $preferencia : 'es';
}

function tr(string $texto): string
{
    $idioma = idioma();
    if ($idioma === 'es') return $texto;
    static $catalogo;
    $catalogo ??= require __DIR__ . '/traducciones.php';
    return $catalogo[$texto][$idioma === 'en' ? 0 : 1] ?? $texto;
}

function parametros_idioma(): array
{
    parse_str($_SERVER['QUERY_STRING'] ?? '', $parametros);
    unset($parametros['idioma']);
    return $parametros;
}

function url_idioma(array $parametros): string
{
    $ruta = ruta_solicitada() ?? '';
    if (!preg_match('~^(?:[a-z][a-z0-9-]*(?:\.php|/[1-9][0-9]*)?/?)?$~D', $ruta)) {
        $ruta = '';
    }
    $consulta = http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
    return url($ruta . ($consulta === '' ? '' : '?' . $consulta));
}

function guardar_idioma_solicitado(): void
{
    $nuevo = $_GET['idioma'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($nuevo) || !isset(IDIOMAS[$nuevo])) {
        return;
    }

    global $config;
    $https = strtolower($_SERVER['HTTPS'] ?? '');
    setcookie('facepaw_idioma', $nuevo, [
        'expires' => time() + 31536000,
        'path' => rtrim((string) parse_url($config['base_url'] ?? '', PHP_URL_PATH), '/') . '/',
        'secure' => $https !== '' && $https !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    header('Cache-Control: no-store');
    header('Location: ' . url_idioma(parametros_idioma()), true, 303);
    exit;
}
