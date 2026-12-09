<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--clip')) {
    fwrite(STDERR, "Uso: php app/evaluar-busqueda.php conjunto.json [--clip]\n");
    exit(2);
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/busqueda-visual.php';

function foto_evaluacion($archivo): string
{
    $ruta = is_string($archivo) && $archivo !== '' ? realpath($archivo) : false;
    if (!$ruta || !is_file($ruta) || !is_readable($ruta) || !@getimagesize($ruta)) {
        throw new InvalidArgumentException('Todas las rutas deben apuntar a imágenes legibles.');
    }
    return $ruta;
}

$archivos = [];
$temporal = null;
$usarIdentidad = $argc === 2;
try {
    $manifiesto = realpath($argv[1]);
    if (!$manifiesto || !is_file($manifiesto)) throw new InvalidArgumentException('No se encontró el conjunto de evaluación.');
    $datos = json_decode(file_get_contents($manifiesto), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($datos['galeria'] ?? null) || !array_is_list($datos['galeria']) || !$datos['galeria'] ||
        !is_array($datos['consultas'] ?? null) || !array_is_list($datos['consultas']) || !$datos['consultas']) {
        throw new InvalidArgumentException('Incluye una galería y al menos una consulta.');
    }
    chdir(dirname($manifiesto));

    $galeria = [];
    $hashes = [];
    foreach ($datos['galeria'] as $mascota) {
        $id = $mascota['id'] ?? null;
        if (!is_string($id) || trim($id) === '' || isset($galeria[$id]) ||
            !in_array($mascota['especie'] ?? null, ['Perro', 'Gato', 'Otro'], true) || !is_array($mascota['fotos'] ?? null) || !$mascota['fotos']) {
            throw new InvalidArgumentException('Cada mascota de la galería necesita un ID único, especie y al menos una foto.');
        }
        $mascota['fotos'] = array_map('foto_evaluacion', $mascota['fotos']);
        foreach ($mascota['fotos'] as $ruta) $hashes[hash_file('sha256', $ruta)] = true;
        $galeria[$id] = $mascota;
    }

    $resumen = [];
    foreach ($datos['consultas'] as &$consulta) {
        $tipo = $consulta['tipo'] ?? null;
        $esperada = $consulta['esperada'] ?? null;
        if (!in_array($tipo, ['misma_imagen', 'otra_foto', 'sin_coincidencia'], true) ||
            ($tipo === 'sin_coincidencia' ? $esperada !== null : (!is_string($esperada) || !isset($galeria[$esperada])))) {
            throw new InvalidArgumentException('Cada consulta necesita un tipo válido y la identidad esperada si está en la galería.');
        }
        $consulta['foto'] = foto_evaluacion($consulta['foto'] ?? null);
        if ($tipo !== 'misma_imagen' && isset($hashes[hash_file('sha256', $consulta['foto'])])) {
            throw new InvalidArgumentException('Una consulta de otra foto o sin coincidencia repite un archivo de la galería.');
        }
        $resumen[$tipo] ??= $tipo === 'sin_coincidencia' ? ['total' => 0, 'con_resultados' => 0] : ['total' => 0, 'top_1' => 0, 'top_3' => 0];
    }
    unset($consulta);

    $temporal = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'petlocate-eval-' . bin2hex(random_bytes(12));
    if (!mkdir($temporal, 0700)) throw new RuntimeException('No se pudo preparar la carpeta temporal de evaluación.');
    $config['upload_dir'] = $temporal;
    $config['upload_url'] = 'evaluacion';
    $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('CREATE TABLE reportes (id INTEGER PRIMARY KEY, nombre TEXT, especie TEXT, estado TEXT, tipo TEXT, color TEXT, direccion_referencia TEXT, fecha_evento TEXT);
                CREATE TABLE fotos (id INTEGER PRIMARY KEY, reporte_id INTEGER, archivo TEXT, embedding TEXT);
                CREATE TABLE fotos_identidad (foto_id INTEGER, modelo TEXT, embedding TEXT)');
    $reporte = $pdo->prepare("INSERT INTO reportes (id, nombre, especie, estado) VALUES (?, ?, ?, 'activo')");
    $foto = $pdo->prepare('INSERT INTO fotos (reporte_id, archivo, embedding) VALUES (?, ?, ?)');
    $identidadFoto = $pdo->prepare('INSERT INTO fotos_identidad (foto_id, modelo, embedding) VALUES (?, ?, ?)');
    $fotosIdentificadas = 0;
    $numero = 0;
    foreach ($galeria as $mascota) {
        $reporte->execute([++$numero, $mascota['id'], $mascota['especie']]);
        foreach ($mascota['fotos'] as $ruta) {
            $visual = ai_visual_data_from_file($ruta, false, $usarIdentidad);
            if ($visual === null) throw new RuntimeException('La IA no devolvió un vector para una foto de la galería.');
            $nombre = bin2hex(random_bytes(12));
            $destino = $temporal . DIRECTORY_SEPARATOR . $nombre;
            $archivos[] = $destino;
            if (!copy($ruta, $destino)) throw new RuntimeException('No se pudo preparar una copia temporal.');
            $foto->execute([$numero, 'evaluacion/' . $nombre, json_encode($visual['embedding'], JSON_THROW_ON_ERROR)]);
            $identidad = $visual['identidad'];
            if (($identidad['especie'] ?? '') === $mascota['especie']) {
                $identidadFoto->execute([$pdo->lastInsertId(), MODELO_IDENTIDAD_MASCOTA, json_encode($identidad['embedding'], JSON_THROW_ON_ERROR)]);
                $fotosIdentificadas++;
            }
        }
    }

    $detalles = [];
    foreach ($datos['consultas'] as $indice => $consulta) {
        $inicio = hrtime(true);
        $visual = ai_visual_data_from_file($consulta['foto'], true, $usarIdentidad);
        if ($visual === null) throw new RuntimeException('La IA no devolvió un vector para la consulta ' . ($indice + 1) . '.');
        $resultado = buscar_con_datos_visuales($pdo, $consulta['foto'], $visual, '');
        $especie = $resultado['especie_detectada'];
        $matches = $resultado['coincidencias'];
        $tiempo = round((hrtime(true) - $inicio) / 1e6);
        $tipo = $consulta['tipo'];
        $esperada = $consulta['esperada'] ?? null;
        $encontradas = array_slice(array_column($matches, 'nombre'), 0, 3);
        $resumen[$tipo]['total']++;
        if ($esperada === null) {
            $resumen[$tipo]['con_resultados'] += (int) (bool) $matches;
        } else {
            $resumen[$tipo]['top_1'] += (int) (($encontradas[0] ?? null) === $esperada);
            $resumen[$tipo]['top_3'] += (int) in_array($esperada, $encontradas, true);
        }
        $detalles[] = ['consulta' => $indice + 1, 'tipo' => $tipo, 'esperada' => $esperada, 'primeras_tres' => $encontradas,
                       'especie_detectada' => $especie ?: null, 'tiempo_ms' => $tiempo];
    }
    echo json_encode(['fotos_con_identidad' => $fotosIdentificadas, 'resumen' => $resumen, 'consultas' => $detalles], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    $codigo = 1;
} finally {
    foreach ($archivos as $ruta) if (is_file($ruta)) unlink($ruta);
    if ($temporal !== null && is_dir($temporal)) rmdir($temporal);
}
exit($codigo ?? 0);
