<?php
// Busca config.php fuera de public_html; permite una ruta alternativa por variable de entorno.
$configPath = getenv('TUPOINT_MASCOTAS_CONFIG') ?: '';
if ($configPath === '') {
  foreach ([dirname(__DIR__) . '/config.php', dirname(__DIR__, 2) . '/config.php'] as $candidate) {
    if (is_file($candidate)) { $configPath = $candidate; break; }
  }
}
if ($configPath === '' || !is_file($configPath)) $configPath = __DIR__ . '/config.example.php';
$config = require $configPath;
if (getenv('VERCEL') === '1') {
  ini_set('display_errors', '0');
  session_save_path(sys_get_temp_dir());
  $config = array_replace($config, [
    'base_url' => '',
    'public_base_url' => getenv('FACEPAW_PUBLIC_URL') ?: '',
    'db_driver' => getenv('FACEPAW_DB_DRIVER') ?: 'mysql',
    'db_host' => getenv('FACEPAW_DB_HOST') ?: 'localhost',
    'db_port' => getenv('FACEPAW_DB_PORT') ?: '',
    'db_name' => getenv('FACEPAW_DB_NAME') ?: '',
    'db_user' => getenv('FACEPAW_DB_USER') ?: '',
    'db_pass' => (string) getenv('FACEPAW_DB_PASSWORD'),
    'session_driver' => getenv('FACEPAW_SESSION_DRIVER') ?: 'files',
    'ai_url' => getenv('FACEPAW_AI_URL') ?: '',
    'ai_api_key' => getenv('FACEPAW_AI_API_KEY') ?: '',
    'google_credentials_file' => '',
    'google_client_id' => (string) getenv('FACEPAW_GOOGLE_CLIENT_ID'),
    'google_client_secret' => (string) getenv('FACEPAW_GOOGLE_CLIENT_SECRET'),
    'google_redirect_uri' => (string) getenv('FACEPAW_GOOGLE_REDIRECT_URI'),
    'resend_api_key' => (string) getenv('FACEPAW_RESEND_API_KEY'),
    'gmail_app_password' => (string) getenv('FACEPAW_GMAIL_APP_PASSWORD'),
    'recovery_from' => (string) getenv('FACEPAW_RECOVERY_FROM'),
    'demo_mode' => false,
  ]);
}
require_once __DIR__ . '/rutas.php';
require_once __DIR__ . '/idioma.php';
guardar_idioma_solicitado();
redirigir_ruta_antigua();
if (session_status() !== PHP_SESSION_ACTIVE) {
  if (($config['session_driver'] ?? '') === 'pgsql') {
    require_once __DIR__ . '/sesion-postgres.php';
    try {
      session_set_cookie_params(['path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
      ini_set('session.use_strict_mode', '1');
      ini_set('session.gc_probability', '1');
      ini_set('session.gc_divisor', '100');
      session_set_save_handler(new SesionPostgres(db_conectar(), (int) ini_get('session.gc_maxlifetime')), true);
      if (!session_start()) throw new RuntimeException('No se pudo iniciar la sesión.');
    } catch (Exception $error) {
      error_log('Error al iniciar sesión de FacePaw: ' . $error->getCode());
      http_response_code(503);
      exit('El acceso no está disponible en este momento.');
    }
  } else {
    session_start();
  }
}

function db(): PDO {
  static $pdo = null;
  return $pdo ??= db_conectar();
}

function db_conectar(): PDO {
  global $config;
  $postgres = ($config['db_driver'] ?? 'mysql') === 'pgsql';
  $puerto = $config['db_port'] ?? '';
  $dsn = ($postgres ? 'pgsql' : 'mysql') . ':host=' . $config['db_host'] . ';dbname=' . $config['db_name'];
  if ($postgres) {
    $dsn .= ';port=' . (int) ($puerto ?: 5432);
    $dsn .= str_ends_with($config['db_host'], '.pooler.supabase.com')
      ? ';sslmode=verify-full;sslrootcert=' . __DIR__ . '/supabase-ca.crt'
      : ';sslmode=require';
  } elseif ($puerto !== '') {
    $dsn .= ';port=' . (int) $puerto;
  }
  $conexion = new PDO($dsn . ($postgres ? '' : ';charset=utf8mb4'), $config['db_user'], $config['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  if ($postgres) $conexion->exec('SET search_path TO facepaw, extensions, public');
  return $conexion;
}

function db_postgres(PDO $pdo): bool {
  return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
}

function db_insertar_id(PDO $pdo, string $sql, array $parametros): int {
  $postgres = db_postgres($pdo);
  $consulta = $pdo->prepare($sql . ($postgres ? ' RETURNING id' : ''));
  $consulta->execute($parametros);
  return (int) ($postgres ? $consulta->fetchColumn() : $pdo->lastInsertId());
}

function db_tabla_ausente(PDOException $error): bool {
  return in_array($error->getCode(), ['42S02', '42P01'], true);
}

function db_duplicado(PDOException $error): bool {
  return $error->getCode() === '23505' || (int) ($error->errorInfo[1] ?? 0) === 1062;
}
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string { global $config; return rtrim($config['base_url'] ?? '', '/') . '/' . ruta_publica($path); }
function logged_user(): ?array {
  static $verificado = null;
  $user = $_SESSION['usuario'] ?? null;
  if (!$user) return null;
  $version = (int) ($user['version_acceso'] ?? 0);
  $clave = [(int) $user['id'], $version];
  if ($verificado === $clave) return $user;
  try {
    $consulta = db()->prepare('SELECT version_acceso FROM usuarios WHERE id = ? AND activo = 1');
    $consulta->execute([$user['id']]);
    $versionActual = $consulta->fetchColumn();
  } catch (PDOException $error) {
    // Durante el despliegue, las sesiones previas siguen funcionando hasta aplicar la migración.
    if (!in_array($error->getCode(), ['42S22', '42703'], true)) return null;
    $versionActual = 0;
  }
  if ($versionActual === false || (int) $versionActual !== $version) {
    unset($_SESSION['usuario']);
    return null;
  }
  $verificado = $clave;
  return $user;
}
function require_login(): void { if (!logged_user()) { header('Location: '.url('ingresar.php')); exit; } }
function admin_activo(): bool {
  $user = logged_user();
  if (($user['rol'] ?? '') !== 'admin') return false;
  $query = db()->prepare("SELECT 1 FROM usuarios WHERE id = ? AND rol = 'admin' AND activo = 1");
  $query->execute([$user['id']]);
  return (bool) $query->fetchColumn();
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(int $failureStatus = 419): void {
  $expected = $_SESSION['csrf'] ?? '';
  $submitted = $_POST['csrf'] ?? null;
  if ($expected === '' || !is_string($submitted) || !hash_equals($expected, $submitted)) {
    http_response_code($failureStatus);
    exit('La sesión expiró. Recarga la página e inténtalo de nuevo.');
  }
}
function json_out(array $data, int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function valid_image(array $file): bool { return isset($file['tmp_name']) && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 8*1024*1024 && @getimagesize($file['tmp_name']) !== false; }
function store_image(array $file): string {
  global $config;
  if (!valid_image($file)) throw new RuntimeException('La imagen debe ser válida y pesar máximo 8 MB.');
  $info = getimagesize($file['tmp_name']); $mime = $info['mime'] ?? '';
  $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime] ?? null;
  if (!$ext) throw new RuntimeException('Formato permitido: JPG, PNG, WEBP o GIF.');
  if (!is_dir($config['upload_dir']) && !mkdir($config['upload_dir'], 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
  $name = bin2hex(random_bytes(18)).'.'.$ext;
  if (!move_uploaded_file($file['tmp_name'], rtrim($config['upload_dir'],'/').'/'.$name)) throw new RuntimeException('No se pudo guardar la imagen.');
  return rtrim($config['upload_url'],'/').'/'.$name;
}
function cosine_similarity(array $a, array $b): float {
  if (!$a || count($a)!==count($b)) return 0.0;
  $dot=0.0; $na=0.0; $nb=0.0;
  foreach ($a as $i=>$x) { $y=(float)$b[$i]; $x=(float)$x; $dot += $x*$y; $na += $x*$x; $nb += $y*$y; }
  if ($na<=0 || $nb<=0) return 0.0;
  return max(-1.0,min(1.0,$dot/(sqrt($na)*sqrt($nb))));
}
function report_image(array $report): string { return $report['archivo'] ?? 'assets/paw-placeholder.svg'; }
function local_upload_path(string $publicPath): ?string {
  global $config;
  $uploadUrl = trim((string)($config['upload_url'] ?? ''), '/');
  $publicPath = ltrim($publicPath, '/');
  if ($uploadUrl === '' || strpos($publicPath, $uploadUrl.'/') !== 0) return null;
  $file = basename($publicPath);
  $path = rtrim((string)$config['upload_dir'], '/\\').DIRECTORY_SEPARATOR.$file;
  return is_file($path) ? $path : null;
}
const UMBRAL_SIMILITUD_CLIP = 0.82;
const MODELO_IDENTIDAD_MASCOTA = 'open-noodle-pet-small-rfdetr-nano-v1';

function visual_embedding($vector): ?array {
  if (!is_array($vector) || !array_is_list($vector) || count($vector) !== 512) return null;
  $hasValue = false;
  foreach ($vector as $value) {
    if ((!is_int($value) && !is_float($value)) || !is_finite($value)) return null;
    $hasValue = $hasValue || $value != 0;
  }
  return $hasValue ? $vector : null;
}

function ai_embedding_from_file(string $path): ?array {
  return ai_visual_data_from_file($path)['embedding'] ?? null;
}

function ai_visual_data_from_file(string $path, bool $classify = false, bool $identify = false): ?array {
  global $config;
  $base = rtrim((string)($config['ai_url'] ?? ''), '/');
  if ($base === '' || !is_file($path)) return null;
  $mime = @mime_content_type($path) ?: 'image/jpeg';
  try {
    if (function_exists('curl_init')) {
      $ch = curl_init($base . '/embedding?' . http_build_query(['clasificar' => $classify, 'identificar_mascota' => $identify]));
      $headers = [];
      if (!empty($config['ai_api_key'])) $headers[] = 'Authorization: Bearer '.$config['ai_api_key'];
      curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => ['file' => new CURLFile($path, $mime, 'foto.jpg')],
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 20,
      ]);
      $raw = curl_exec($ch);
      $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if ($raw !== false && $status >= 200 && $status < 300) {
        $decoded = json_decode($raw, true);
        $embedding = visual_embedding($decoded['embedding'] ?? null);
        if ($embedding !== null) {
          $identity = $decoded['identidad'] ?? null;
          $identityVector = ($identity['modelo'] ?? '') === MODELO_IDENTIDAD_MASCOTA && in_array($identity['especie'] ?? '', ['Perro', 'Gato'], true)
            ? visual_embedding($identity['embedding'] ?? null) : null;
          return ['embedding' => $embedding, 'especie' => $decoded['especie'] ?? null,
                  'identidad' => $identityVector === null ? null : ['especie' => $identity['especie'], 'embedding' => $identityVector]];
        }
      }
    }
  } catch (Throwable $e) {}
  return null;
}
function guardar_identidad_foto(PDO $pdo, int $fotoId, string $especie, ?array $identidad): bool {
  if ($identidad === null || strcasecmp(trim($especie), $identidad['especie']) !== 0) return false;
  try {
    $guardar = $pdo->prepare(db_postgres($pdo)
      ? 'INSERT INTO fotos_identidad (foto_id, modelo, embedding) VALUES (?, ?, ?) ON CONFLICT (foto_id, modelo) DO NOTHING'
      : 'INSERT IGNORE INTO fotos_identidad (foto_id, modelo, embedding) VALUES (?, ?, ?)');
    $guardar->execute([$fotoId, MODELO_IDENTIDAD_MASCOTA, json_encode($identidad['embedding'], JSON_THROW_ON_ERROR)]);
    return $guardar->rowCount() > 0;
  } catch (PDOException $error) {
    if (!db_tabla_ausente($error)) error_log($error->getMessage());
    return false;
  }
}
function image_palette_profile(string $path, int $size=24): ?array {
  if (!extension_loaded('gd') || !is_file($path)) return null;
  $info = @getimagesize($path);
  if (!$info) return null;
  [$w,$h] = $info;
  $mime = $info['mime'] ?? '';
  $create = ['image/jpeg'=>'imagecreatefromjpeg','image/png'=>'imagecreatefrompng','image/webp'=>'imagecreatefromwebp','image/gif'=>'imagecreatefromgif'][$mime] ?? null;
  if (!$create || !function_exists($create)) return null;
  $src = @$create($path);
  if (!$src) return null;
  $thumb = imagecreatetruecolor($size, $size);
  imagecopyresampled($thumb, $src, 0, 0, 0, 0, $size, $size, $w, $h);
  imagedestroy($src);
  $bins = ['white'=>0,'black'=>0,'gray'=>0,'brown'=>0,'tan'=>0,'cream'=>0,'other'=>0];
  $avg = [0,0,0];
  $total = $size*$size;
  for ($y=0; $y<$size; $y++) {
    for ($x=0; $x<$size; $x++) {
      $rgb = imagecolorat($thumb, $x, $y);
      $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255;
      $avg[0]+=$r; $avg[1]+=$g; $avg[2]+=$b;
      $max=max($r,$g,$b); $min=min($r,$g,$b); $sat=$max===0?0:($max-$min)/$max; $light=($max+$min)/2;
      if ($light >= 218 && $sat < .24) $bins['white']++;
      elseif ($light <= 58) $bins['black']++;
      elseif ($sat < .16) $bins['gray']++;
      elseif ($r > 150 && $g > 125 && $b > 85 && $sat < .33) $bins['cream']++;
      elseif ($r > 128 && $g > 88 && $b < 115) $bins['tan']++;
      elseif ($r > 72 && $g > 38 && $g < 125 && $b < 95) $bins['brown']++;
      else $bins['other']++;
    }
  }
  imagedestroy($thumb);
  foreach ($avg as $i=>$v) $avg[$i] = $v/$total;
  return ['bins'=>$bins,'avg'=>$avg,'total'=>$total];
}
function dominant_pet_color(string $path): array {
  $profile = image_palette_profile($path, 36);
  if (!$profile) return ['valor'=>'','confianza'=>0.0,'hex'=>null];
  $bins = $profile['bins']; $total = max(1, (int)$profile['total']);
  arsort($bins);
  $top = array_key_first($bins);
  $ratio = $bins[$top] / $total;
  $map = ['white'=>'Blanco','black'=>'Negro','gray'=>'Gris','brown'=>'Marrón','tan'=>'Canela','cream'=>'Crema','other'=>'Mixto'];
  [$r,$g,$b] = array_map(fn($v)=>(int)round($v), $profile['avg']);
  if (($bins['white'] / $total) >= .30) { $top = 'white'; $ratio = max($ratio, $bins['white'] / $total); }
  if (($bins['white'] + $bins['cream']) / $total >= .46 && $bins['brown'] / $total < .22) {
    $top = $bins['white'] >= $bins['cream'] ? 'white' : 'cream';
    $ratio = ($bins['white'] + $bins['cream']) / $total;
  }
  return ['valor'=>$map[$top] ?? '', 'confianza'=>round(min(.96, max(.46, $ratio)), 4), 'hex'=>sprintf('#%02x%02x%02x',$r,$g,$b)];
}
function local_visual_similarity(string $aPath, string $bPath): ?float {
  if (is_file($aPath) && is_file($bPath) && @sha1_file($aPath) === @sha1_file($bPath)) return 1.0;
  $a = image_palette_profile($aPath, 20);
  $b = image_palette_profile($bPath, 20);
  if (!$a || !$b) return null;
  $keys = array_keys($a['bins']);
  $distance = 0.0;
  foreach ($keys as $k) {
    $pa = $a['bins'][$k] / max(1, $a['total']);
    $pb = $b['bins'][$k] / max(1, $b['total']);
    $distance += abs($pa - $pb);
  }
  $avgDist = 0.0;
  for ($i=0; $i<3; $i++) $avgDist += abs($a['avg'][$i] - $b['avg'][$i]) / 255;
  $score = 1 - min(1, ($distance / 2) * .72 + ($avgDist / 3) * .28);
  return max(0.0, min(1.0, $score));
}
