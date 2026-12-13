<?php

const RUTAS_PAGINAS = [
    'index.php' => '',
    'buscar.php' => 'buscar-por-foto',
    'mapa.php' => 'mapa',
    'detalle.php' => 'reportes',
    'afiche.php' => 'afiche',
    'reportar.php' => 'reportar',
    'adopciones.php' => 'adopciones',
    'alertas.php' => 'alertas',
    'ingresar.php' => 'iniciar-sesion',
    'recuperar-contrasena.php' => 'recuperar-contrasena',
    'restablecer-contrasena.php' => 'restablecer-contrasena',
    'registro.php' => 'crear-cuenta',
    'mis-reportes.php' => 'mis-reportes',
    'mi-cuenta.php' => 'mi-cuenta',
    'privacidad.php' => 'privacidad',
    'denunciar.php' => 'denunciar',
    'panel-adopciones.php' => 'panel-de-adopciones',
    'admin.php' => 'administracion',
    'admin-campanas.php' => 'administracion-campanas',
    'veterinarias.php' => 'administracion-veterinarias',
    'salir.php' => 'cerrar-sesion',
];

const RUTAS_CON_ID = ['reportes', 'afiche'];

function ruta_publica(string $referencia): string
{
    [$ruta, $fragmento] = array_pad(explode('#', ltrim($referencia, '/'), 2), 2, null);
    [$archivo, $consulta] = array_pad(explode('?', $ruta, 2), 2, null);
    if (!array_key_exists($archivo, RUTAS_PAGINAS)) {
        return ltrim($referencia, '/');
    }

    $ruta = RUTAS_PAGINAS[$archivo];
    if ($consulta !== null && in_array($ruta, RUTAS_CON_ID, true)) {
        parse_str($consulta, $parametros);
        $id = $parametros['id'] ?? '';
        if (is_string($id) && preg_match('/^[1-9][0-9]*$/D', $id)) {
            $ruta .= '/' . $id;
            unset($parametros['id']);
            $consulta = http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
        }
    }

    return $ruta . ($consulta !== null && $consulta !== '' ? '?' . $consulta : '')
        . ($fragmento !== null ? '#' . $fragmento : '');
}

function ruta_solicitada(): ?string
{
    global $config;
    $base = rtrim((string) parse_url($config['base_url'] ?? '', PHP_URL_PATH), '/') . '/';
    $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    return is_string($ruta) && str_starts_with($ruta, $base) ? substr($ruta, strlen($base)) : null;
}

function redirigir_ruta_antigua(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }

    $ruta = ruta_solicitada();
    if ($ruta === null || !array_key_exists($ruta, RUTAS_PAGINAS)) {
        return;
    }

    $consulta = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . url($ruta . ($consulta !== '' ? '?' . $consulta : '')), true, 302);
    exit;
}
