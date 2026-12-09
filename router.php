<?php
require_once __DIR__ . '/app/bootstrap.php';

$partes = explode('/', rtrim(ruta_solicitada() ?? '', '/'));
$ruta = $partes[0];
$pagina = array_search($ruta, RUTAS_PAGINAS, true);

if ($ruta === '' || $pagina === false || count($partes) > 2
    || (isset($partes[1]) && (!in_array($ruta, RUTAS_CON_ID, true) || !preg_match('/^[1-9][0-9]*$/D', $partes[1])))) {
    http_response_code(404);
    exit('Página no encontrada.');
}

if (isset($partes[1])) {
    $_GET['id'] = $partes[1];
}

define('PAGINA_ACTUAL', $pagina);
require __DIR__ . '/' . $pagina;
