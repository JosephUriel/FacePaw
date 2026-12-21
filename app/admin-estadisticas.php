<?php

$today = new DateTimeImmutable('today', new DateTimeZone('America/Lima'));
$week = $today->modify('monday this week');
$month = $today->modify('first day of this month');
$year = $today->setDate((int) $today->format('Y'), 1, 1);
$periods = [
    'dia' => ['Hoy', $today, 7, 'day', 'Últimos 7 días', 'd/m'],
    'semana' => ['Esta semana', $week, 8, 'week', 'Últimas 8 semanas', 'd/m'],
    'mes' => ['Este mes', $month, 12, 'month', 'Últimos 12 meses', 'm/y'],
    'ano' => ['Este año', $year, 5, 'year', 'Últimos 5 años', 'Y'],
];
$period = filter_input(INPUT_GET, 'periodo');
if (!isset($periods[$period])) $period = 'dia';
[, $periodStart, $bucketCount, $unit, $chartTitle, $dateFormat] = $periods[$period];
$chartStart = $periodStart->modify('-' . ($bucketCount - 1) . ' ' . $unit);
$rangeStart = min($year, $week, $chartStart);

$reportsQuery = $pdo->prepare("SELECT fecha_evento, tipo, COUNT(*) AS cantidad FROM reportes
                               WHERE tipo IN ('perdida', 'encontrada') AND fecha_evento BETWEEN ? AND ?
                               GROUP BY fecha_evento, tipo ORDER BY fecha_evento");
$reportsQuery->execute([$rangeStart->format('Y-m-d'), $today->format('Y-m-d')]);
$dailyReports = $reportsQuery->fetchAll(PDO::FETCH_ASSOC);

$periodTotals = [];
foreach ($periods as $key => [, $start]) {
    $periodTotals[$key] = ['perdida' => 0, 'encontrada' => 0];
    $firstDate = $start->format('Y-m-d');
    foreach ($dailyReports as $report) {
        if ($report['fecha_evento'] >= $firstDate) $periodTotals[$key][$report['tipo']] += (int) $report['cantidad'];
    }
}

$chart = [];
$bucket = $chartStart;
while ($bucket <= $periodStart) {
    $next = $bucket->modify('+1 ' . $unit);
    $firstDate = $bucket->format('Y-m-d');
    $endDate = $next->format('Y-m-d');
    $counts = ['perdida' => 0, 'encontrada' => 0];
    foreach ($dailyReports as $report) {
        if ($report['fecha_evento'] >= $firstDate && $report['fecha_evento'] < $endDate) {
            $counts[$report['tipo']] += (int) $report['cantidad'];
        }
    }
    $chart[] = [
        'label' => $bucket->format($dateFormat),
        'range' => $bucket->format('d/m/Y') . ($unit === 'day' ? '' : ' – ' . min($today, $next->modify('-1 day'))->format('d/m/Y')),
        'lost' => $counts['perdida'],
        'found' => $counts['encontrada'],
    ];
    $bucket = $next;
}
$chartMax = max(1, max(array_column($chart, 'lost')), max(array_column($chart, 'found')));
$chartStep = max(1, (int) ceil($chartMax / 4));
$chartScale = (int) ceil($chartMax / $chartStep) * $chartStep;
$chartLost = array_sum(array_column($chart, 'lost'));
$chartFound = array_sum(array_column($chart, 'found'));
$lastPoint = $chart[array_key_last($chart)];

$reportMetrics = $pdo->query("SELECT COUNT(CASE WHEN tipo = 'perdida' AND estado = 'activo' THEN 1 END) AS perdidas_activas,
                                     COUNT(CASE WHEN estado = 'recuperada' THEN 1 END) AS recuperadas,
                                     COUNT(CASE WHEN tipo = 'encontrada' AND estado = 'activo' THEN 1 END) AS hallazgos,
                                     COUNT(CASE WHEN estado IN ('cerrado', 'oculto') THEN 1 END) AS archivados
                              FROM reportes")->fetch();
$statusBreakdown = [
    'lost' => ['Pérdidas activas', (int) $reportMetrics['perdidas_activas']],
    'found' => ['Hallazgos activos', (int) $reportMetrics['hallazgos']],
    'reunited' => ['Reencuentros', (int) $reportMetrics['recuperadas']],
    'archived' => ['Cerrados u ocultos', (int) $reportMetrics['archivados']],
];
$reportTotal = array_sum(array_column($statusBreakdown, 1));
$ringStops = [];
$runningCount = 0;
foreach ($statusBreakdown as $id => [, $count]) {
    if (!$count) continue;
    $startPercent = 100 * $runningCount / $reportTotal;
    $runningCount += $count;
    $endPercent = 100 * $runningCount / $reportTotal;
    $ringStops[$id] = sprintf('var(--status-%s) %.6F%% %.6F%%', $id, $startPercent, $endPercent);
}
$ringGradient = count($ringStops) > 1 ? 'conic-gradient(' . implode(', ', $ringStops) . ')'
    : ($reportTotal ? 'var(--status-' . array_key_first($ringStops) . ')' : 'var(--admin-line)');
$clinicTotal = (int) $pdo->query('SELECT COUNT(*) FROM veterinarias')->fetchColumn();
