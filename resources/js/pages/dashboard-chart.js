// Grafik Dashboard KPI NutriCare (KF-53).
import { Chart } from '../charts/register';

function initTrendChart(canvas) {
    const raw = canvas.dataset.chart;
    if (!raw) return;

    const payload = JSON.parse(raw);

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: payload.labels || [],
            datasets: (payload.datasets || []).map((ds, idx) => ({
                label: ds.label,
                data: ds.data,
                borderColor: ds.color,
                backgroundColor: idx === 0
                    ? (ctx) => {
                        const { chart } = ctx;
                        const { ctx: c, chartArea } = chart;
                        if (!chartArea) return 'rgba(15, 118, 110, 0.12)';
                        const grad = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                        grad.addColorStop(0, 'rgba(15, 118, 110, 0.18)');
                        grad.addColorStop(1, 'rgba(15, 118, 110, 0.01)');
                        return grad;
                    }
                    : 'transparent',
                fill: idx === 0 ? 'origin' : false,
                borderWidth: 2,
                tension: 0.25,
                pointRadius: (ctx) => (ctx.dataIndex === (payload.labels?.length ?? 1) - 1 ? 4.5 : 3),
                pointHoverRadius: 6,
                pointBackgroundColor: (ctx) => (ctx.dataIndex === (payload.labels?.length ?? 1) - 1 ? '#ffffff' : ds.color),
                pointBorderColor: ds.color,
                pointBorderWidth: 2,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 8, right: 6 },
            },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (item) => `${item.dataset.label}: ${item.formattedValue}%`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: (ctx) => (ctx.index === (payload.labels?.length ?? 1) - 1 ? '#0f172a' : '#64748b'),
                        font: (ctx) => ({
                            size: 11,
                            weight: ctx.index === (payload.labels?.length ?? 1) - 1 ? '700' : '500',
                        }),
                    },
                },
                y: {
                    min: 0,
                    max: 100,
                    border: { display: false, dash: [4, 4] },
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        stepSize: 25,
                        color: '#94a3b8',
                        font: { size: 11 },
                        callback: (value) => `${value}%`,
                    },
                },
            },
        },
    });
}

function initDonutChart(canvas) {
    const raw = canvas.dataset.chart;
    if (!raw) return;

    const payload = JSON.parse(raw);

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: payload.labels || [],
            datasets: [
                {
                    data: payload.values || [],
                    backgroundColor: payload.colors || ['#0d9488', '#64748b', '#ea580c'],
                    borderWidth: 0,
                    hoverOffset: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (item) => `${item.label}: ${Number(item.raw).toLocaleString('id-ID')} balita`,
                    },
                },
            },
        },
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const trendCanvas = document.getElementById('trendGiziChart');
    if (trendCanvas) initTrendChart(trendCanvas);

    const donutCanvas = document.getElementById('distribusiGiziChart');
    if (donutCanvas) initDonutChart(donutCanvas);
});
