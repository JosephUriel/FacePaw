<?php

function veterinarias_publicas(PDO $pdo): array
{
    $clinicas = $pdo->query('SELECT m.id, v.nombre, v.whatsapp, m.distrito, m.direccion, m.logo, m.latitud, m.longitud
        FROM veterinarias_mapa m
        JOIN veterinarias v ON v.usuario_id = m.veterinaria_id AND v.activo = 1
        JOIN usuarios u ON u.id = v.usuario_id AND u.activo = 1
        WHERE m.publicada = 1 AND m.latitud IS NOT NULL AND m.longitud IS NOT NULL
        ORDER BY v.nombre, m.id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($clinicas as $i => $clinica) {
        if (!preg_match('/^[1-9][0-9]{7,14}$/D', (string)$clinica['whatsapp'])) {
            $clinicas[$i]['whatsapp'] = null;
        }
    }
    return $clinicas;
}

function perfil_veterinaria(PDO $pdo, int $usuario): array
{
    $q = $pdo->prepare('SELECT * FROM veterinarias_mapa WHERE veterinaria_id = ?');
    $q->execute([$usuario]);
    return $q->fetch(PDO::FETCH_ASSOC) ?: [];
}

function guardar_perfil_veterinaria(PDO $pdo, int $usuario, array $datos, array $archivo): void
{
    $lat = trim((string) ($datos['latitud'] ?? ''));
    $lng = trim((string) ($datos['longitud'] ?? ''));
    $distrito = trim((string) ($datos['distrito'] ?? ''));
    $direccion = trim((string) ($datos['direccion'] ?? ''));
    $publicada = (int) (($datos['publicada'] ?? '') === '1');
    if (mb_strlen($distrito) > 100 || mb_strlen($direccion) > 180) {
        throw new RuntimeException(tr('Revisa la longitud del distrito y la dirección.'));
    }
    if ($publicada || $lat !== '' || $lng !== '') {
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180
            || (round((float)$lat, 6) == 0 && round((float)$lng, 6) == 0)) {
            throw new RuntimeException(tr('Marca la ubicación de la veterinaria en el mapa.'));
        }
    }
    $nuevo = null;
    $hayLogo = ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hayLogo) {
        $info = valid_image($archivo) ? getimagesize($archivo['tmp_name']) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $archivo['size'] > 2 * 1024 * 1024 || max($info[0], $info[1]) > 4096) {
            throw new RuntimeException(tr('Usa un logo JPG, PNG o WebP de hasta 2 MB y 4096 píxeles por lado.'));
        }
    }
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare('SELECT v.usuario_id FROM veterinarias v JOIN usuarios u ON u.id = v.usuario_id
            WHERE v.usuario_id = ? AND v.activo = 1 AND u.activo = 1 FOR UPDATE');
        $q->execute([$usuario]);
        if (!$q->fetchColumn()) throw new RuntimeException(tr('Acceso denegado.'));
        $anterior = perfil_veterinaria($pdo, $usuario);
        if ($hayLogo) $nuevo = store_image($archivo);
        $logo = $nuevo ?? (isset($datos['quitar_logo']) ? null : ($anterior['logo'] ?? null));
        $sql = $anterior
            ? 'UPDATE veterinarias_mapa SET logo=?, distrito=?, direccion=?, latitud=?, longitud=?, publicada=? WHERE veterinaria_id=?'
            : 'INSERT INTO veterinarias_mapa (logo,distrito,direccion,latitud,longitud,publicada,veterinaria_id) VALUES (?,?,?,?,?,?,?)';
        $pdo->prepare($sql)->execute([$logo, $distrito, $direccion, $lat === '' ? null : (float)$lat,
            $lng === '' ? null : (float)$lng, $publicada, $usuario]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($nuevo && ($ruta = local_upload_path($nuevo))) unlink($ruta);
        throw $e;
    }
    if (!empty($anterior['logo']) && $logo !== $anterior['logo'] && ($ruta = local_upload_path($anterior['logo']))) {
        unlink($ruta);
    }
}
