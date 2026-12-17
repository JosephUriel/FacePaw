<?php
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../app/adopciones.php';

header('Cache-Control: no-store');
$usuario = (int) usuario_actual($pdo)['id'];
$metodo = $_SERVER['REQUEST_METHOD'];
if (!in_array($metodo, ['GET','POST'], true)) {
    header('Allow: GET, POST, OPTIONS');
    out(['error' => 'Método no permitido.'], 405);
}

$nuevaFoto = null;
try {
    $pdo->beginTransaction();
    $acceso = $pdo->prepare('SELECT v.usuario_id FROM veterinarias v JOIN usuarios u ON u.id=v.usuario_id
        WHERE v.usuario_id=? AND v.activo=1 AND u.activo=1' . ($metodo === 'POST' ? ' FOR UPDATE' : ''));
    $acceso->execute([$usuario]);
    if (!$acceso->fetchColumn()) {
        $pdo->rollBack();
        out(['error' => 'Necesitas una cuenta de veterinaria activa.'], 403);
    }
    if ($metodo === 'GET') {
        $q = $pdo->prepare('SELECT id,nombre,especie,sexo,edad,descripcion,foto,estado
            FROM adopciones WHERE veterinaria_id=? ORDER BY id DESC');
        $q->execute([$usuario]);
        $items = $q->fetchAll(PDO::FETCH_ASSOC);
        $pdo->commit();
        out(['items' => $items]);
    }

    $accion = $_POST['accion'] ?? '';
    if (!in_array($accion, ['publicar','editar','estado'], true)) {
        throw new DomainException('Acción no válida.');
    }
    if ($accion !== 'publicar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $q = $pdo->prepare('SELECT id FROM adopciones WHERE id=? AND veterinaria_id=? FOR UPDATE');
        $q->execute([$id ?: 0, $usuario]);
        if (!$q->fetchColumn()) {
            $pdo->rollBack();
            out(['error'=>'Esta publicación no está disponible.'], 404);
        }
    }
    if ($accion === 'estado') {
        $estado = $_POST['estado'] ?? '';
        if (!in_array($estado, ['disponible','adoptada','oculta'], true)) {
            throw new DomainException('Estado no válido.');
        }
        $pdo->prepare('UPDATE adopciones SET estado=? WHERE id=? AND veterinaria_id=?')
            ->execute([$estado, $id, $usuario]);
    } else {
        $campos = [];
        foreach (['nombre','especie','sexo','edad','descripcion'] as $campo) {
            $campos[$campo] = trim((string)filter_input(INPUT_POST, $campo));
        }
        if (!texto_adopcion_valido($campos['nombre'],100) || !texto_adopcion_valido($campos['descripcion'],1200)
            || ($campos['edad'] !== '' && !texto_adopcion_valido($campos['edad'],50))
            || !in_array($campos['especie'],['Perro','Gato','Otro'],true)
            || !in_array($campos['sexo'],['Sin confirmar','Macho','Hembra'],true)) {
            throw new DomainException('Revisa el nombre, la especie, el sexo, la edad y la descripción.');
        }
        if ($accion === 'publicar' || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $nuevaFoto = store_image($_FILES['foto'] ?? []);
        }
        if ($accion === 'publicar') {
            $pdo->prepare('INSERT INTO adopciones (veterinaria_id,nombre,especie,sexo,edad,descripcion,foto)
                VALUES (?,?,?,?,?,?,?)')->execute([$usuario,...array_values($campos),$nuevaFoto]);
        } else {
            $pdo->prepare('UPDATE adopciones SET nombre=?,especie=?,sexo=?,edad=?,descripcion=?,foto=COALESCE(?,foto)
                WHERE id=? AND veterinaria_id=?')->execute([...array_values($campos),$nuevaFoto,$id,$usuario]);
        }
    }
    $pdo->commit();
    out(['ok'=>true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($nuevaFoto && ($ruta = local_upload_path($nuevaFoto))) unlink($ruta);
    if ($e instanceof DomainException || get_class($e) === RuntimeException::class) {
        out(['error'=>$e->getMessage()],422);
    }
    error_log($e->getMessage());
    out(['error'=>'No se pudieron procesar las adopciones.'],500);
}
