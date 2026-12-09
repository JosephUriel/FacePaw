<?php
require_once __DIR__ . '/app/bootstrap.php';
require_login();

if (!admin_activo()) {
    http_response_code(403);
    exit('Acceso restringido al administrador.');
}
header('Cache-Control: no-store');

$pdo = db();
$msg = $_SESSION['admin_aviso'] ?? '';
unset($_SESSION['admin_aviso']);
$adoptionStates = ['disponible' => 'Disponible', 'adoptada' => 'Adoptada', 'oculta' => 'Oculta'];
$reportStates = ['activo', 'oculto', 'cerrado', 'recuperada'];
$clinicId = filter_input(INPUT_GET, 'veterinaria', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$adminSection = filter_input(INPUT_GET, 'seccion') ?: (isset($_GET['adopciones']) ? 'adopciones' : ($clinicId || isset($_GET['reportes']) ? 'mascotas' : 'estadisticas'));
$sectionTitles = ['estadisticas' => 'Estadísticas', 'mascotas' => 'Mascotas', 'adopciones' => 'Adopciones'];
if (!isset($sectionTitles[$adminSection])) $adminSection = 'estadisticas';

$reportType = filter_input(INPUT_GET, 'tipo');
if (!in_array($reportType, ['perdida', 'encontrada'], true)) $reportType = '';
$legacyPage = $adminSection === 'adopciones' ? 'adopciones' : 'reportes';
$pageOptions = ['options' => ['min_range' => 1, 'max_range' => 1000000]];
$page = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, $pageOptions)
    ?: filter_input(INPUT_GET, $legacyPage, FILTER_VALIDATE_INT, $pageOptions) ?: 1;
$pageSize = 25;
$adminLink = static function (int $pageNumber, ?string $section = null) use ($adminSection, $clinicId, $reportType): string {
    $section ??= $adminSection;
    return url('admin.php?' . http_build_query(array_filter([
        'seccion' => $section,
        'veterinaria' => $clinicId,
        'tipo' => $section === 'mascotas' ? $reportType : '',
        'pagina' => $pageNumber,
    ])));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(403);
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $estado = filter_input(INPUT_POST, 'estado') ?? '';
    $type = filter_input(INPUT_POST, 'tipo') ?? 'reporte';
    $isAdoption = $type === 'adopcion';
    if (!$id || ($isAdoption ? !isset($adoptionStates[$estado]) : ($type !== 'reporte' || !in_array($estado, $reportStates, true)))) {
        http_response_code(400);
        exit('Selecciona un estado válido.');
    }

    $update = $pdo->prepare($isAdoption ? 'UPDATE adopciones SET estado=? WHERE id=?' : 'UPDATE reportes SET estado=? WHERE id=?');
    $update->execute([$estado, $id]);
    $_SESSION['admin_aviso'] = $update->rowCount() === 1 ? 'Estado actualizado.' : 'No hubo cambios en el estado.';
    header('Location: ' . $adminLink($page, $isAdoption ? 'adopciones' : 'mascotas'), true, 303);
    exit;
}

if ($adminSection === 'estadisticas') {
    require __DIR__ . '/app/admin-estadisticas.php';
} else {
    $clinics = $pdo->query('SELECT usuario_id, nombre FROM veterinarias ORDER BY nombre, usuario_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $conditions = [];
    $parameters = [];
    if ($adminSection === 'adopciones') {
        $sql = 'SELECT a.id, a.nombre, a.especie, a.sexo, a.edad, a.descripcion, a.foto, a.estado, a.creado_en,
                       v.usuario_id, v.nombre AS veterinaria
                FROM adopciones a JOIN veterinarias v ON v.usuario_id = a.veterinaria_id';
        if ($clinicId) $conditions[] = 'a.veterinaria_id = :clinica';
        $order = 'a.creado_en DESC, a.id DESC';
    } else {
        $sql = 'SELECT r.id, r.tipo, r.nombre, r.estado, r.direccion_referencia, u.correo, v.nombre AS veterinaria,
                       (SELECT COUNT(*) FROM denuncias d WHERE d.reporte_id = r.id) AS denuncias
                FROM reportes r JOIN usuarios u ON u.id = r.usuario_id
                LEFT JOIN veterinarias v ON v.usuario_id = r.usuario_id';
        if ($clinicId) $conditions[] = 'r.usuario_id = :clinica';
        if ($reportType !== '') {
            $conditions[] = 'r.tipo = :tipo';
            $parameters[':tipo'] = $reportType;
        }
        $order = 'denuncias DESC, r.creado_en DESC, r.id DESC';
    }
    if ($conditions) $sql .= ' WHERE ' . implode(' AND ', $conditions);
    $query = $pdo->prepare($sql . ' ORDER BY ' . $order . ' LIMIT :limite OFFSET :inicio');
    if ($clinicId) $query->bindValue(':clinica', $clinicId, PDO::PARAM_INT);
    foreach ($parameters as $key => $value) $query->bindValue($key, $value);
    $query->bindValue(':limite', $pageSize + 1, PDO::PARAM_INT);
    $query->bindValue(':inicio', ($page - 1) * $pageSize, PDO::PARAM_INT);
    $query->execute();
    $records = $query->fetchAll();
    $hasNextPage = count($records) > $pageSize;
    if ($hasNextPage) array_pop($records);
    if ($adminSection === 'mascotas' && !$clinicId && $reportType === '') {
        $mes = db_postgres($pdo) ? "TO_CHAR(creado_en, 'YYYY-MM')" : "DATE_FORMAT(creado_en, '%Y-%m')";
        $reportMonths = $pdo->query("SELECT $mes AS mes, COUNT(*) AS cantidad FROM reportes
                                      GROUP BY mes ORDER BY mes DESC LIMIT 12")->fetchAll(PDO::FETCH_KEY_PAIR);
        $reportZones = $pdo->query('SELECT direccion_referencia, COUNT(*) AS cantidad FROM reportes
                                    GROUP BY direccion_referencia ORDER BY cantidad DESC, direccion_referencia LIMIT 10')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= h($sectionTitles[$adminSection]) ?> · Administración · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/admin.css?v=6')) ?>">
    <?php if ($adminSection === 'estadisticas'): ?>
        <script src="<?= h(url('assets/pages/admin-estadisticas.js')) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="admin-page">
<div class="admin-shell">
    <?php include __DIR__ . '/partials/admin-menu.php'; ?>
    <main class="admin-main" id="contenido">
        <?php if ($msg): ?><p class="admin-notice" role="status"><?= h($msg) ?></p><?php endif; ?>
        <?php if ($adminSection === 'estadisticas'): ?>
            <?php include __DIR__ . '/partials/admin-estadisticas.php'; ?>
        <?php else: ?>
            <div class="admin-section-head">
                <div>
                    <h1><?= h($sectionTitles[$adminSection]) ?></h1>
                    <p><?= $adminSection === 'mascotas' ? 'Revisa los reportes de pérdida, hallazgo y las denuncias.' : 'Revisa y modera las mascotas que las clínicas publican en adopción.' ?></p>
                </div>
                <?php if ($adminSection === 'adopciones'): ?>
                    <a class="admin-button admin-button-outline" href="<?= h(url('adopciones.php?vista=admin')) ?>">Ver catálogo <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
            <form class="admin-surface admin-filter" method="get" aria-label="Filtrar publicaciones">
                <input type="hidden" name="seccion" value="<?= h($adminSection) ?>">
                <div>
                    <label for="veterinaria">Clínica</label>
                    <select id="veterinaria" name="veterinaria">
                        <option value="0">Todas las publicaciones</option>
                        <?php foreach ($clinics as $id => $name): ?>
                            <option value="<?= (int) $id ?>"<?= $clinicId === (int) $id ? ' selected' : '' ?>><?= h($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($adminSection === 'mascotas'): ?>
                    <div>
                        <label for="tipo-reporte">Tipo de reporte</label>
                        <select id="tipo-reporte" name="tipo">
                            <option value="">Todos los reportes</option>
                            <option value="perdida"<?= $reportType === 'perdida' ? ' selected' : '' ?>><?= h(tr('Mascotas perdidas')) ?></option>
                            <option value="encontrada"<?= $reportType === 'encontrada' ? ' selected' : '' ?>><?= h(tr('Mascotas encontradas')) ?></option>
                        </select>
                    </div>
                <?php endif; ?>
                <button class="admin-button admin-button-primary" type="submit">Filtrar</button>
            </form>
            <?php if ($adminSection === 'mascotas'): ?>
                <?php $rows = $records; include __DIR__ . '/partials/admin-mascotas.php'; ?>
                <?php if (isset($reportMonths, $reportZones)): ?>
                    <div class="admin-report-breakdown">
                        <?php foreach (['Reportes publicados por mes' => $reportMonths, 'Zonas con más reportes' => $reportZones] as $label => $counts): ?>
                            <details class="admin-surface">
                                <summary><?= h($label) ?></summary>
                                <?php if (!$counts): ?><p>No hay reportes registrados.</p><?php endif; ?>
                                <dl>
                                    <?php foreach ($counts as $name => $count): ?>
                                        <div><dt><?= h($name ?: 'Sin referencia') ?></dt><dd><?= (int) $count ?></dd></div>
                                    <?php endforeach; ?>
                                </dl>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <?php $adoptionRows = $records; include __DIR__ . '/partials/admin-adopciones.php'; ?>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
