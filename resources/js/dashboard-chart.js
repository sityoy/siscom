import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const chart = document.getElementById('incomeChart');
if (chart) {
    const payments = JSON.parse(chart.dataset.payments);
    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
    const monthLabel = (value) => {
        const [year, month] = value.split('-').map(Number);

        return new Date(year, month - 1).toLocaleDateString('id-ID', {
            month: 'short',
            year: '2-digit',
        });
    };

    new Chart(chart, {
        type: 'bar',
        data: {
            labels: payments.map(payment => monthLabel(payment.month)),
            datasets: [{
                label: 'Pembayaran',
                data: payments.map(payment => payment.total),
                backgroundColor: 'rgba(37, 99, 235, .78)',
                borderColor: '#2563eb',
                borderWidth: 1,
                borderRadius: 7,
                maxBarThickness: 42,
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: context => ` ${currency.format(context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b' },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(148, 163, 184, .18)' },
                    ticks: {
                        color: '#64748b',
                        callback: value => currency.format(value),
                    },
                },
            },
        },
    });
}
