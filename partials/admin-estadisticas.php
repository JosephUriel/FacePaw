<div class="admin-section-head">
    <div>
        <h1>Estadísticas</h1>
        <p>Mascotas perdidas según la fecha registrada de la pérdida.</p>
    </div>
</div>

<section class="admin-periods" aria-label="Mascotas perdidas por período">
    <?php foreach ($periods as $key => [$label, $start]): ?>
        <a class="admin-period" href="<?= h(url('admin.php?periodo=' . $key)) ?>"<?= $period === $key ? ' aria-current="true"' : '' ?>>
            <span><?= h($label) ?></span>
            <strong><?= number_format($periodTotals[$key]) ?></strong>
            <small><?= h($start->format('d/m/Y')) ?><?= $key === 'dia' ? '' : ' – ' . h($today->format('d/m/Y')) ?></small>
        </a>
    <?php endforeach; ?>
</section>

<div class="admin-dashboard-charts">
    <section class="admin-surface admin-chart" aria-labelledby="admin-chart-title">
        <header class="admin-chart-header">
            <div>
                <h2 id="admin-chart-title">Tendencia de pérdidas</h2>
                <p><?= h($chartTitle) ?></p>
            </div>
            <a class="admin-button admin-button-outline" href="<?= h(url('admin.php?seccion=mascotas&tipo=perdida')) ?>">Ver reportes <span aria-hidden="true">↗</span></a>
        </header>
        <p class="admin-chart-total"><strong><?= number_format($chartTotal) ?></strong><span><?= $chartTotal === 1 ? 'pérdida reportada' : 'pérdidas reportadas' ?></span></p>
        <div class="admin-chart-plot" style="--chart-steps: <?= intdiv($chartScale, $chartStep) ?>">
            <div class="admin-chart-axis" aria-hidden="true">
                <?php for ($tick = $chartScale; $tick >= 0; $tick -= $chartStep): ?>
                    <span><?= number_format($tick) ?></span>
                <?php endfor; ?>
            </div>
            <ul class="admin-chart-bars" aria-label="<?= h($chartTitle) ?>">
                <?php foreach ($chart as $index => $point): ?>
                    <?php $selectedPoint = $index === array_key_last($chart); ?>
                    <li>
                        <button type="button" class="admin-chart-point" data-range="<?= h($point['range']) ?>" data-count="<?= $point['count'] ?>"
                            aria-label="<?= h($point['range'] . ' · ' . $point['count'] . ($point['count'] === 1 ? ' reporte' : ' reportes')) ?>"
                            aria-pressed="<?= $selectedPoint ? 'true' : 'false' ?>">
                            <span class="admin-chart-track" aria-hidden="true">
                                <span class="admin-chart-bar" style="--bar-height: <?= 100 * $point['count'] / $chartScale ?>%"></span>
                            </span>
                            <span class="admin-chart-label" aria-hidden="true"><?= h($point['label']) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <output class="admin-chart-detail" id="admin-chart-detail">
            <span data-chart-range><?= h($lastPoint['range']) ?></span>
            <strong data-chart-count><?= number_format($lastPoint['count']) ?> <?= $lastPoint['count'] === 1 ? 'reporte' : 'reportes' ?></strong>
        </output>
    </section>

    <section class="admin-surface admin-status" aria-labelledby="admin-status-title">
        <h2 id="admin-status-title">Estado de los reportes</h2>
        <div class="admin-status-ring" style="--status-ring: <?= h($ringGradient) ?>" aria-hidden="true">
            <div><strong><?= number_format($reportTotal) ?></strong><span>reportes</span></div>
        </div>
        <dl class="admin-status-legend">
            <?php foreach ($statusBreakdown as $id => [$label, $count]): ?>
                <div style="--status-color: var(--status-<?= h($id) ?>)">
                    <dt><?= h($label) ?></dt>
                    <dd><?= number_format($count) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <a class="admin-status-clinics" href="<?= h(url('veterinarias.php')) ?>"><span>Clínicas registradas</span><strong><?= number_format($clinicTotal) ?> <span aria-hidden="true">↗</span></strong></a>
    </section>
</div>
