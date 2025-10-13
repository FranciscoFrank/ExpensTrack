// js/chart.js - Ініціалізація діаграми витрат

document.addEventListener('DOMContentLoaded', function() {
    const chartCanvas = document.getElementById('expensesChart');

    if (!chartCanvas) {
        return;
    }

    const labels = JSON.parse(chartCanvas.dataset.labels || '[]');
    const data = JSON.parse(chartCanvas.dataset.data || '[]').map(Number);
    const colors = JSON.parse(chartCanvas.dataset.colors || '[]');


    if (labels.length === 0 || data.length === 0) {
        return;
    }

    new Chart(chartCanvas, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 14
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = ((value / total) * 100).toFixed(1);
                            return label + ': ' + value.toFixed(2) + ' ₴ (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
});