const chart = document.querySelector('.admin-chart-bars');
const detail = document.querySelector('#admin-chart-detail');

if (chart && detail) {
    const range = detail.querySelector('[data-chart-range]');
    const total = detail.querySelector('[data-chart-count]');
    const format = new Intl.NumberFormat('es-PE');
    let selected = chart.querySelector('[aria-pressed="true"]');

    chart.addEventListener('click', (event) => {
        const point = event.target.closest('.admin-chart-point');
        if (!point || point === selected) return;

        selected?.setAttribute('aria-pressed', 'false');
        point.setAttribute('aria-pressed', 'true');
        selected = point;

        const count = Number(point.dataset.count);
        range.textContent = point.dataset.range;
        total.textContent = `${format.format(count)} ${count === 1 ? 'reporte' : 'reportes'}`;
    });
}
