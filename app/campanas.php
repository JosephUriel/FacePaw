<?php

function sedes_publicas_campanas(PDO $pdo): array
{
    $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
    $query = $pdo->prepare('SELECT s.id, s.distrito, s.sector, s.lugar, s.latitud, s.longitud, s.inicio, s.fin,
                                  c.titulo, c.organizador, c.servicios, c.afiche
                           FROM campanas_sedes s JOIN campanas_veterinarias c ON c.id = s.campana_id
                           WHERE c.publicada = 1 AND s.fin > ?
                           ORDER BY s.inicio, s.id');
    $query->execute([$ahora->format('Y-m-d H:i:s')]);
    return $query->fetchAll();
}

function horario_sede_campana(array $sede): string
{
    $zona = new DateTimeZone('America/Lima');
    $inicio = new DateTimeImmutable($sede['inicio'], $zona);
    $fin = new DateTimeImmutable($sede['fin'], $zona);
    $formatoFin = $inicio->format('Y-m-d') === $fin->format('Y-m-d') ? 'g:i a' : 'd/m/Y g:i a';
    return $inicio->format('d/m/Y, g:i a') . ' – ' . $fin->format($formatoFin);
}

function datos_form_campana(array $datos, array $campos): array
{
    $resultado = [];
    foreach ($campos as $campo) {
        $resultado[$campo] = is_string($datos[$campo] ?? null) ? trim($datos[$campo]) : '';
    }
    return $resultado;
}

function fecha_sede_campana(string $valor): ?DateTimeImmutable
{
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valor, new DateTimeZone('America/Lima'));
    return $fecha && $fecha->format('Y-m-d\TH:i') === $valor && $fecha->format('Y') >= 1000 ? $fecha : null;
}

function validar_campana(array $campana, array $sedes): array
{
    foreach (['titulo' => 160, 'organizador' => 160, 'servicios' => 600] as $campo => $maximo) {
        if (!preg_match('/\A.{1,' . $maximo . '}\z/su', $campana[$campo])) {
            throw new InvalidArgumentException('Completa el nombre, la entidad organizadora y los servicios de la campaña.');
        }
    }
    if (!$sedes) {
        throw new InvalidArgumentException('Agrega al menos una sede.');
    }

    foreach ($sedes as $indice => &$sede) {
        $numero = $indice + 1;
        foreach (['distrito' => 100, 'sector' => 100, 'lugar' => 180] as $campo => $maximo) {
            if (!preg_match('/\A.{1,' . $maximo . '}\z/su', $sede[$campo])) {
                throw new InvalidArgumentException("Completa el distrito, el sector y el lugar de la sede $numero.");
            }
        }
        $inicio = fecha_sede_campana($sede['inicio']);
        $fin = fecha_sede_campana($sede['fin']);
        if (!$inicio || !$fin || $fin <= $inicio) {
            throw new InvalidArgumentException("Revisa el horario de la sede $numero. El fin debe ser posterior al inicio.");
        }
        $lat = filter_var($sede['latitud'], FILTER_VALIDATE_FLOAT);
        $lng = filter_var($sede['longitud'], FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lng === false || !is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
            throw new InvalidArgumentException("Marca una ubicación válida en el mapa para la sede $numero.");
        }
        $sede['inicio'] = $inicio->format('Y-m-d H:i:s');
        $sede['fin'] = $fin->format('Y-m-d H:i:s');
        $sede['latitud'] = $lat;
        $sede['longitud'] = $lng;
    }
    unset($sede);
    return $sedes;
}

function guardar_campana(PDO $pdo, int $id, array $campana, array $sedes, ?string $nuevoAfiche, bool $quitarAfiche): array
{
    $pdo->beginTransaction();
    try {
        $anterior = null;
        if ($id) {
            $query = $pdo->prepare('SELECT afiche FROM campanas_veterinarias WHERE id = ? FOR UPDATE');
            $query->execute([$id]);
            $fila = $query->fetch();
            if (!$fila) throw new InvalidArgumentException('La campaña ya no está disponible.');
            $anterior = $fila['afiche'];
        }
        $afiche = $nuevoAfiche ?? ($quitarAfiche ? null : $anterior);
        $datos = [$campana['titulo'], $campana['organizador'], $campana['servicios'], $afiche, $campana['publicada']];

        if ($id) {
            $pdo->prepare('UPDATE campanas_veterinarias SET titulo=?, organizador=?, servicios=?, afiche=?, publicada=? WHERE id=?')
                ->execute([...$datos, $id]);
            $pdo->prepare('DELETE FROM campanas_sedes WHERE campana_id=?')->execute([$id]);
        } else {
            $pdo->prepare('INSERT INTO campanas_veterinarias (titulo, organizador, servicios, afiche, publicada) VALUES (?, ?, ?, ?, ?)')
                ->execute($datos);
            $id = (int) $pdo->lastInsertId();
        }
        $insert = $pdo->prepare('INSERT INTO campanas_sedes (campana_id, distrito, sector, lugar, latitud, longitud, inicio, fin)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($sedes as $sede) {
            $insert->execute([$id, $sede['distrito'], $sede['sector'], $sede['lugar'], $sede['latitud'], $sede['longitud'], $sede['inicio'], $sede['fin']]);
        }
        $pdo->commit();
        return [$id, $anterior !== $afiche ? $anterior : null];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
