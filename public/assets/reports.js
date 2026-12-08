// We render the two admin report charts from the JSON block printed in reports.php.
const data = JSON.parse(document.getElementById('chart-data').textContent);

const projectColour = '#3859ff';
const serviceColour = '#d9782d';
const gridColour = '#eeeff3';
const textColour = '#656b81';

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = textColour;

const money = (value) => '$' + Number(value).toLocaleString();

const barStyle = {
    borderRadius: 4,
    borderSkipped: 'start',
    borderColor: '#ffffff',
    borderWidth: 2,
    maxBarThickness: 36,
};

new Chart(document.getElementById('revenue-chart'), {
    type: 'bar',
    data: {
        labels: data.revenue.labels,
        datasets: [
            { label: 'Projects', data: data.revenue.projects, backgroundColor: projectColour, ...barStyle },
            { label: 'Services', data: data.revenue.services, backgroundColor: serviceColour, ...barStyle },
        ],
    },
    options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
            tooltip: {
                callbacks: {
                    label: (item) => `${item.dataset.label}: ${money(item.raw)}`,
                    footer: (items) => 'Total: ' + money(items.reduce((sum, item) => sum + item.raw, 0)),
                },
            },
        },
        scales: {
            x: { stacked: true, grid: { display: false } },
            y: { stacked: true, grid: { color: gridColour }, border: { display: false }, ticks: { callback: money } },
        },
    },
});

new Chart(document.getElementById('status-chart'), {
    type: 'bar',
    data: {
        labels: data.status.labels,
        datasets: [{ label: 'Projects', data: data.status.values, backgroundColor: projectColour, ...barStyle }],
    },
    options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColour }, border: { display: false }, ticks: { precision: 0 } },
            y: { grid: { display: false } },
        },
    },
});
