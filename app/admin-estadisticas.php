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

$lossesQuery = $pdo->prepare("SELECT fecha_evento, COUNT(*) AS cantidad FROM reportes
                              WHERE tipo = 'perdida' AND fecha_evento BETWEEN ? AND ?
                              GROUP BY fecha_evento ORDER BY fecha_evento");
$lossesQuery->execute([$rangeStart->format('Y-m-d'), $today->format('Y-m-d')]);
$losses = $lossesQuery->fetchAll(PDO::FETCH_KEY_PAIR);

$periodTotals = [];
foreach ($periods as $key => [, $start]) {
    $periodTotals[$key] = 0;
    $firstDate = $start->format('Y-m-d');
    foreach ($losses as $date => $count) {
        if ($date >= $firstDate) $periodTotals[$key] += (int) $count;
    }
}

$chart = [];
$bucket = $chartStart;
while ($bucket <= $periodStart) {
    $next = $bucket->modify('+1 ' . $unit);
    $firstDate = $bucket->format('Y-m-d');
    $endDate = $next->format('Y-m-d');
    $count = 0;
    foreach ($losses as $date => $dailyCount) {
        if ($date >= $firstDate && $date < $endDate) $count += (int) $dailyCount;
    }
    $chart[] = [
        'label' => $bucket->format($dateFormat),
        'range' => $bucket->format('d/m/Y') . ($unit === 'day' ? '' : ' – ' . min($today, $next->modify('-1 day'))->format('d/m/Y')),
        'count' => $count,
    ];
    $bucket = $next;
}
$chartMax = max(1, max(array_column($chart, 'count')));
$chartStep = max(1, (int) ceil($chartMax / 4));
$chartScale = (int) ceil($chartMax / $chartStep) * $chartStep;
$chartTotal = array_sum(array_column($chart, 'count'));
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
