<?php

function veterinaria_activa(int $userId): ?array
{
    $query = db()->prepare('SELECT v.nombre, v.whatsapp FROM veterinarias v
                            JOIN usuarios u ON u.id = v.usuario_id
                            WHERE v.usuario_id = ? AND v.activo = 1 AND u.activo = 1');
    $query->execute([$userId]);
    return $query->fetch() ?: null;
}

function adopciones_publicas(int $limit, int $offset = 0): array
{
    $query = db()->prepare("SELECT a.id, a.nombre, a.especie, a.sexo, a.edad, a.descripcion, a.foto,
                                   v.nombre AS veterinaria, v.whatsapp
                            FROM adopciones a
                            JOIN veterinarias v ON v.usuario_id = a.veterinaria_id AND v.activo = 1
                            JOIN usuarios u ON u.id = v.usuario_id AND u.activo = 1
                            WHERE a.estado = 'disponible'
                            ORDER BY a.creado_en DESC, a.id DESC LIMIT ? OFFSET ?");
    $query->bindValue(1, $limit, PDO::PARAM_INT);
    $query->bindValue(2, $offset, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll();
}

function texto_adopcion_valido(string $value, int $max): bool
{
    return preg_match('/^.{1,' . $max . '}$/usD', $value) === 1;
}
