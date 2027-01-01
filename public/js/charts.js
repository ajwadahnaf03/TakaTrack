/*
 * Draws every <canvas data-chart="..."> with Chart.js (R16, R17, R20).
 * The page passes the numbers as JSON: { labels, series: [{ name, values, color }], horizontal, stacked, money }
 */
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.font.size = 13;

document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
    const data = JSON.parse(canvas.dataset.chart);
    const styles = getComputedStyle(document.documentElement);
    const text = styles.getPropertyValue('--muted').trim();
    const line = styles.getPropertyValue('--border').trim();
    const surface = styles.getPropertyValue('--surface').trim();
    const number = new Intl.NumberFormat('en-US', data.money ? { minimumFractionDigits: 2, maximumFractionDigits: 2 } : {});
    const short = new Intl.NumberFormat('en-US', { notation: 'compact' });
    const sign = data.money ? '৳' : '';

    const valueAxis = {
        stacked: data.stacked,
        beginAtZero: true,
        border: { display: false },
        grid: { color: line },
        ticks: { color: text, maxTicksLimit: 6, precision: data.money ? undefined : 0, callback: (value) => sign + short.format(value) },
    };
    const labelAxis = {
        stacked: data.stacked,
        border: { color: line },
        grid: { display: false },
        ticks: { color: text, autoSkip: !data.horizontal },
    };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: data.series.map((series) => ({
                label: series.name,
                data: series.values,
                backgroundColor: series.color,
                borderColor: surface, // a thin gap between bars that touch
                borderWidth: data.stacked ? 1 : 0,
                borderRadius: data.stacked ? 0 : 4,
                maxBarThickness: 28,
            })),
        },
        options: {
            indexAxis: data.horizontal ? 'y' : 'x',
            maintainAspectRatio: false, // the box around the canvas sets the height
            interaction: { mode: 'index', axis: data.horizontal ? 'y' : 'x', intersect: false },
            scales: data.horizontal ? { x: valueAxis, y: labelAxis } : { x: labelAxis, y: valueAxis },
            plugins: {
                legend: { display: data.series.length > 1, position: 'bottom', labels: { color: text, boxWidth: 12, boxHeight: 12 } },
                tooltip: {
                    filter: (item) => item.raw > 0 || data.series.length < 3,
                    callbacks: { label: (item) => ' ' + item.dataset.label + ': ' + sign + number.format(item.raw) },
                },
            },
        },
    });
});
