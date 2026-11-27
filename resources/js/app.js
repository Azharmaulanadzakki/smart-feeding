import Chart from 'chart.js/auto';

/**
 * Warna grafik diambil dari design token Ocean Blue agar konsisten
 * dengan seluruh antarmuka.
 */
const palette = {
    primary: '#2563EB',
    primarySoft: 'rgba(37, 99, 235, 0.12)',
    sky: '#38BDF8',
    success: '#16A34A',
    warning: '#F59E0B',
    danger: '#DC2626',
    muted: '#64748B',
    line: '#E2E8F0',
    ink: '#334155',
};

Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = palette.muted;
Chart.defaults.borderColor = palette.line;

const numberFormat = new Intl.NumberFormat('id-ID');

function buildOptions(type, data) {
    const isDoughnut = type === 'doughnut';

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: {
                display: Boolean(data.legend),
                position: 'bottom',
                labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 16 },
            },
            tooltip: {
                backgroundColor: '#0F172A',
                padding: 10,
                cornerRadius: 6,
                titleFont: { size: 12, weight: '600' },
                bodyFont: { size: 12 },
                callbacks: {
                    label: (context) => ` ${numberFormat.format(context.parsed.y ?? context.parsed)} g`,
                },
            },
        },
    };

    if (!isDoughnut) {
        options.scales = {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10, padding: 6 },
            },
            y: {
                beginAtZero: true,
                grid: { color: palette.line, drawTicks: false },
                border: { display: false },
                ticks: {
                    padding: 8,
                    callback: (value) => numberFormat.format(value),
                },
            },
        };
    }

    return options;
}

function buildConfig(type, data) {
    if (type === 'line') {
        return {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: data.label ?? 'Konsumsi pakan (gram)',
                        data: data.values,
                        borderColor: palette.primary,
                        backgroundColor: palette.primarySoft,
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        pointHoverBackgroundColor: palette.primary,
                    },
                ],
            },
            options: buildOptions(type, data),
        };
    }

    if (type === 'bar') {
        return {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: data.label ?? 'Konsumsi pakan (gram)',
                        data: data.values,
                        backgroundColor: palette.primary,
                        hoverBackgroundColor: '#1D4ED8',
                        borderRadius: 4,
                        maxBarThickness: 36,
                    },
                ],
            },
            options: buildOptions(type, data),
        };
    }

    if (type === 'doughnut') {
        return {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        data: data.values,
                        backgroundColor: data.colors ?? [palette.success, palette.muted, palette.warning],
                        borderWidth: 0,
                        hoverOffset: 4,
                    },
                ],
            },
            options: { ...buildOptions(type, data), cutout: '68%' },
        };
    }

    return {
        type: 'bar',
        data: { labels: [], datasets: [] },
        options: buildOptions('bar', {}),
    };
}

function renderChart(canvas) {
    const id = canvas.dataset.chart;
    const source = document.getElementById(`chart-data-${id}`);

    if (!source) {
        return;
    }

    if (canvas._chartInstance) {
        canvas._chartInstance.destroy();
    }

    try {
        const payload = JSON.parse(source.textContent);
        canvas._chartInstance = new Chart(canvas, buildConfig(payload.type, payload));
    } catch (error) {
        console.error('Gagal merender grafik', id, error);
    }
}

function renderAllCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach(renderChart);
}

document.addEventListener('DOMContentLoaded', renderAllCharts);
document.addEventListener('livewire:navigated', renderAllCharts);

window.SmartFeeding = { palette, renderAllCharts };
