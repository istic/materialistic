import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const read = (el, key) => JSON.parse(el.dataset[key] ?? 'null');

const PALETTE = ['#16a34a', '#2563eb', '#dc2626', '#f59e0b', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];

for (const el of document.querySelectorAll('canvas[data-chart="pie"]')) {
    new Chart(el, {
        type: 'pie',
        data: {
            labels: read(el, 'labels'),
            datasets: [{ data: read(el, 'values'), backgroundColor: read(el, 'colors') ?? PALETTE }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { title: { display: true, text: el.dataset.title } },
        },
    });
}

for (const el of document.querySelectorAll('canvas[data-chart="stacked-bar"]')) {
    new Chart(el, {
        type: 'bar',
        data: { labels: read(el, 'labels'), datasets: read(el, 'datasets') },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { stacked: true }, y: { stacked: true } },
            plugins: { title: { display: true, text: el.dataset.title } },
        },
    });
}

for (const el of document.querySelectorAll('canvas[data-chart="bubble"]')) {
    const currency = el.dataset.currency ?? '';
    const chart = new Chart(el, {
        type: 'bubble',
        data: { datasets: read(el, 'datasets') },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { type: 'logarithmic', title: { display: true, text: 'Time allocated to deliver (weeks)' } },
                y: { title: { display: true, text: 'Lateness (weeks)' } },
            },
            plugins: {
                legend: { display: el.dataset.legend !== 'off' },
                title: { display: true, text: el.dataset.title },
                tooltip: {
                    callbacks: {
                        label: (ctx) => [
                            ctx.raw.name,
                            `Category: ${ctx.raw.category}`,
                            `Status: ${ctx.raw.status}`,
                            `Value: ${ctx.raw.value.toFixed(2)} ${currency}`,
                            `Allocated: ${ctx.raw.x} weeks`,
                            `Late: ${ctx.raw.y} weeks`,
                        ],
                    },
                },
            },
        },
    });

    for (const select of document.querySelectorAll(`select[data-category-filter="${el.id}"]`)) {
        select.addEventListener('change', () => {
            chart.data.datasets.forEach((dataset, index) => {
                chart.setDatasetVisibility(index, select.value === '' || dataset.label === select.value);
            });
            chart.update();
        });
    }
}
