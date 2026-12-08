import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const chart = document.getElementById('incomeChart');
const payments = JSON.parse(chart.dataset.payments);

new Chart(chart, {
    type: 'bar',
    data: {
        labels: payments.map(payment => payment.month),
        datasets: [{
            label: 'Revenue',
            data: payments.map(payment => payment.total),
            borderWidth: 1,
            borderRadius: 10,
        }],
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true },
        },
    },
});
