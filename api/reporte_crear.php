<?php
require "_base.php";
require "_coincidencias.php";
require_once __DIR__ . '/../app/alertas-zona.php';
$u = usuario_actual($pdo);

function campo(string $k): string { return trim((string)($_POST[$k] ?? '')); }

$tipo = campo('tipo');
if (!in_array($tipo, ['perdida', 'encontrada'], true)) {
  out(["error" => "Tipo de reporte inválido"], 422);
}

// --- Foto obligatoria ---
if (empty($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  out(["error" => "La foto es obligatoria"], 422);
}
$foto = $_FILES['foto'];
if ($foto['size'] > 8 * 1024 * 1024) out(["error" => "La foto no puede pesar más de 8 MB"], 422);
$info = @getimagesize($foto['tmp_name']);
if (!$info) out(["error" => "El archivo no es una imagen válida"], 422);
$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
if (!$ext) out(["error" => "La foto debe ser JPG, PNG o WEBP"], 422);

// --- Datos obligatorios ---
$especie = campo('especie');
if (mb_strlen($especie) < 3 || mb_strlen($especie) > 40) out(["error" => "Indica la especie"], 422);

$color = campo('color');
if ($color === '' || mb_strlen($color) > 60) out(["error" => "Indica el color"], 422);

$descripcion = campo('descripcion');
if (mb_strlen($descripcion) < 10) out(["error" => "La descripción debe tener al menos 10 caracteres"], 422);

$direccion = campo('direccion_referencia');
if (mb_strlen($direccion) < 5 || mb_strlen($direccion) > 220) out(["error" => "Indica una dirección o referencia"], 422);

$fecha = campo('fecha_evento');
$f = DateTime::createFromFormat('Y-m-d', $fecha);
if (!$f || $f->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d', strtotime('+1 day'))) {
  out(["error" => "La fecha no es válida"], 422);
}

$lat = campo('latitud');
$lng = campo('longitud');
if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180
    || ((float)$lat == 0 && (float)$lng == 0)) {
  out(["error" => "Marca la ubicación en el mapa"], 422);
}

$cn = campo('contacto_nombre');
if (mb_strlen($cn) < 3) out(["error" => "Indica tu nombre de contacto"], 422);

$ct = campo('contacto_telefono');
$digitos = preg_replace('/\D/', '', $ct);
if (strlen($digitos) < 9 || strlen($digitos) > 15) out(["error" => "Teléfono de contacto inválido"], 422);

$cc = campo('contacto_correo');
if (!filter_var($cc, FILTER_VALIDATE_EMAIL)) out(["error" => "Correo de contacto inválido"], 422);

// --- Opcionales ---
$nombre = campo('nombre');
$nombre = $nombre !== '' ? mb_substr($nombre, 0, 120) : null;
$patron = campo('patron');
if (!in_array($patron, ['liso', 'manchas', 'rayado', 'bicolor', ''], true)) $patron = '';

// --- Guardar ---
$carpeta = __DIR__ . "/../uploads/mascotas/";
if (!is_dir($carpeta)) @mkdir($carpeta, 0777, true);
$archivo = bin2hex(random_bytes(16)) . "." . $ext;

$pdo->beginTransaction();
try {
  $pdo->prepare("INSERT INTO reportes
    (usuario_id, tipo, nombre, especie, color, patron, descripcion, fecha_evento,
     latitud, longitud, direccion_referencia, contacto_nombre, contacto_telefono, contacto_correo)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
  ->execute([$u['id'], $tipo, $nombre, $especie, $color, $patron, $descripcion, $fecha,
             $lat, $lng, $direccion, $cn, $ct, $cc]);
  $id = $pdo->lastInsertId();

  if (!move_uploaded_file($foto['tmp_name'], $carpeta . $archivo)) {
    throw new RuntimeException('No se pudo guardar la foto');
  }
  $pdo->prepare("INSERT INTO fotos (reporte_id, archivo) VALUES (?,?)")
      ->execute([$id, "uploads/mascotas/" . $archivo]);
  avisar_zona_del_reporte($pdo, (int) $id);
  $pdo->commit();
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  if (is_file($carpeta . $archivo)) @unlink($carpeta . $archivo);
  out(["error" => "No se pudo guardar el reporte"], 500);
}

$coincidencias = 0;
try { $coincidencias = buscar_coincidencias($pdo, (int)$id); } catch (Throwable $e) {}

out(["ok" => true, "id" => $id, "coincidencias" => $coincidencias]);
