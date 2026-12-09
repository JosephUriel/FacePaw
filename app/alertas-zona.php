<?php

const RADIOS_ALERTA_KM = [1, 3, 5, 10];

function zona_alertas(PDO $pdo, int $usuario): ?array {
    $query = $pdo->prepare('SELECT radio_km FROM alertas_zona WHERE usuario_id = ?');
    $query->execute([$usuario]);
    $radio = $query->fetchColumn();
    return $radio === false ? null : ['radio_km' => (int) $radio];
}

function guardar_zona_alertas(PDO $pdo, int $usuario, array $datos): void {
    $lat = filter_var($datos['latitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $lng = filter_var($datos['longitud'] ?? null, FILTER_VALIDATE_FLOAT);
    $radio = filter_var($datos['radio_km'] ?? null, FILTER_VALIDATE_INT);
    if ($lat === false || abs($lat) > 90 || $lng === false || abs($lng) > 180
        || !in_array($radio, RADIOS_ALERTA_KM, true)) {
        throw new InvalidArgumentException('Selecciona un radio válido y permite el acceso a tu ubicación.');
    }
    $conflicto = db_postgres($pdo)
        ? 'ON CONFLICT (usuario_id) DO UPDATE SET latitud = EXCLUDED.latitud, longitud = EXCLUDED.longitud, radio_km = EXCLUDED.radio_km'
        : 'ON DUPLICATE KEY UPDATE latitud = VALUES(latitud), longitud = VALUES(longitud), radio_km = VALUES(radio_km)';
    $query = $pdo->prepare('INSERT INTO alertas_zona (usuario_id, latitud, longitud, radio_km) VALUES (?, ?, ?, ?) ' . $conflicto);
    $query->execute([$usuario, round($lat, 3), round($lng, 3), $radio]);
}

function desactivar_zona_alertas(PDO $pdo, int $usuario): void {
    $pdo->prepare('DELETE FROM alertas_zona WHERE usuario_id = ?')->execute([$usuario]);
}

function avisar_zona_del_reporte(PDO $pdo, int $reporte): void {
    // La franja de latitud cubre el radio máximo de 10 km. Haversine filtra la distancia real.
    $query = $pdo->prepare(
        "INSERT INTO notificaciones (usuario_id, reporte_id, tipo, titulo, mensaje)
         SELECT z.usuario_id, r.id, r.tipo,
                CASE r.tipo WHEN 'perdida' THEN 'Mascota perdida cerca de ti'
                            ELSE 'Mascota encontrada cerca de ti' END,
                LEFT(CONCAT_WS(' · ', NULLIF(r.nombre, ''), r.especie, r.direccion_referencia), 255)
         FROM reportes r
         JOIN alertas_zona z ON z.latitud BETWEEN r.latitud - 0.091 AND r.latitud + 0.091
         JOIN usuarios u ON u.id = z.usuario_id AND u.activo = 1
         WHERE r.id = ? AND r.estado = 'activo' AND z.usuario_id <> r.usuario_id
           AND 12742 * ASIN(SQRT(LEAST(1,
               POWER(SIN(RADIANS(z.latitud - r.latitud) / 2), 2)
               + COS(RADIANS(r.latitud)) * COS(RADIANS(z.latitud))
               * POWER(SIN(RADIANS(z.longitud - r.longitud) / 2), 2)
           ))) <= z.radio_km"
    );
    $query->execute([$reporte]);
}
