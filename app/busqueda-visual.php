<?php

function especie_busqueda_automatica(?array $datos): string
{
    if (!is_array($datos['especie'] ?? null)) return '';
    $especie = $datos['especie']['valor'] ?? '';
    $confianza = $datos['especie']['confianza'] ?? null;
    if (!is_numeric($confianza) || $confianza < 0.80) return '';
    // The automatic category for other animals also includes photos without a pet.
    return in_array($especie, ['Perro', 'Gato'], true) ? $especie : '';
}

function buscar_con_datos_visuales(PDO $pdo, string $ruta, ?array $visual, string $especie): array
{
    $identidad = $visual['identidad'] ?? null;
    $detectada = $especie === '' ? ($identidad['especie'] ?? especie_busqueda_automatica($visual)) : '';
    $filtro = $especie ?: $detectada;
    $vector = ($identidad['especie'] ?? null) === $filtro ? $identidad['embedding'] : null;
    return ['especie_detectada' => $detectada,
            'coincidencias' => buscar_fotos_parecidas($pdo, $ruta, $visual['embedding'] ?? null, $filtro, $vector)];
}

function buscar_fotos_parecidas(PDO $pdo, string $ruta, ?array $embedding, string $especie, ?array $identidad = null): array
{
    // Require much stronger image similarity when the species cannot narrow the search.
    $threshold = $especie === '' ? 0.94 : UMBRAL_SIMILITUD_CLIP;
    $filtro = match ($especie) {
        'Perro', 'Gato' => 'AND LOWER(TRIM(r.especie)) = ?',
        'Otro' => "AND LOWER(TRIM(r.especie)) NOT IN ('', 'perro', 'gato')",
        default => '',
    };
    $params = in_array($especie, ['Perro', 'Gato'], true) ? [strtolower($especie)] : [];
    $columnas = 'r.id, r.tipo, r.nombre, r.especie, r.color, r.direccion_referencia, r.fecha_evento, f.id AS foto_id, f.archivo, f.embedding';
    $tablas = 'FROM fotos f JOIN reportes r ON r.id = f.reporte_id';
    $condiciones = "WHERE f.id < ? AND r.estado = 'activo' $filtro ORDER BY f.id DESC LIMIT 100";
    $modelo = [];
    if ($identidad !== null) {
        try {
            $query = $pdo->prepare("SELECT $columnas, i.embedding AS identidad_embedding $tablas
                                    LEFT JOIN fotos_identidad i ON i.foto_id = f.id AND i.modelo = ? $condiciones");
            $modelo = [MODELO_IDENTIDAD_MASCOTA];
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') throw $e;
            $identidad = null;
        }
    }
    $query ??= $pdo->prepare("SELECT $columnas $tablas $condiciones");

    $hash = hash_file('sha256', $ruta);
    $size = filesize($ruta);
    $matches = [];
    $before = PHP_INT_MAX;
    do {
        $query->execute([...$modelo, $before, ...$params]);
        $rows = $query->fetchAll();
        foreach ($rows as $row) {
            $before = $row['foto_id'];
            $previous = $matches[$row['id']] ?? null;
            if ($previous && $previous['exacta']) continue;
            $candidate = local_upload_path($row['archivo']);
            if (!$candidate) continue;

            $exact = $hash !== false && filesize($candidate) === $size && hash_file('sha256', $candidate) === $hash;
            $nivel = 0;
            $vectorIdentidad = $identidad !== null ? visual_embedding(json_decode((string) ($row['identidad_embedding'] ?? ''), true)) : null;
            if ($exact) {
                $score = 1.0;
                $nivel = 2;
            } elseif ($vectorIdentidad !== null) {
                $score = cosine_similarity($identidad, $vectorIdentidad);
                if (!is_finite($score) || $score < 0.34) continue;
                $nivel = 1;
            } elseif ($embedding !== null) {
                $stored = visual_embedding(json_decode((string) $row['embedding'], true));
                if ($stored === null) continue;
                $score = cosine_similarity($embedding, $stored);
                if (!is_finite($score) || $score < $threshold) continue;
            } else {
                continue;
            }

            if ($previous && [$nivel, $score] <= [$previous['nivel'], $previous['similitud']]) continue;
            unset($row['embedding'], $row['identidad_embedding']);
            $row['similitud'] = $score;
            $row['nivel'] = $nivel;
            $row['exacta'] = $exact;
            $matches[$row['id']] = $row;
        }
    } while (count($rows) === 100);

    usort($matches, static fn ($a, $b) => ($b['nivel'] <=> $a['nivel']) ?: ($b['similitud'] <=> $a['similitud']));
    return array_slice($matches, 0, 10);
}
