(function () {
    function parseData(root, name, fallback) {
        try {
            return JSON.parse(root.dataset[name] || JSON.stringify(fallback));
        } catch (error) {
            console.error('Invalid dashboard chart data:', name, error);
            return fallback;
        }
    }

    function showChartError(canvasId, message) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.parentElement) return;

        canvas.style.display = 'none';
        const existingError = canvas.parentElement.querySelector('.chart-error');
        if (existingError) {
            existingError.textContent = message;
            return;
        }

        const error = document.createElement('div');
        error.className = 'chart-error';
        error.style.color = '#fca5a5';
        error.style.fontSize = '0.95rem';
        error.style.padding = '18px 0';
        error.style.textAlign = 'center';
        error.textContent = message;
        canvas.parentElement.appendChild(error);
    }

    function createChart(canvasId, config) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const context = canvas.getContext('2d');
        if (!context) {
            showChartError(canvasId, 'بوم نمودار قابل بارگذاری نیست.');
            return;
        }

        new Chart(context, config);
    }

    function renderDashboardCharts() {
        const root = document.getElementById('dashboard-charts-root');
        if (!root || root.dataset.rendered === 'true') return;

        if (typeof Chart === 'undefined') {
            console.error('Chart.js failed to load.');
            ['serviceChart', 'paymentChart', 'incomeChart', 'hourlyChart', 'weekChart'].forEach(function (canvasId) {
                showChartError(canvasId, 'کتابخانه نمودار بارگذاری نشد. لطفا صفحه را یک بار رفرش کنید.');
            });
            return;
        }

        const serviceData = parseData(root, 'service', {});
        const paymentData = parseData(root, 'payment', {});
        const incomeDates = parseData(root, 'incomeDates', []);
        const incomeValues = parseData(root, 'incomeValues', []);
        const hourlyData = parseData(root, 'hourly', []);
        const weekData = parseData(root, 'week', []);
        const weekLabels = parseData(root, 'weekLabels', []);

        root.dataset.rendered = 'true';
        Chart.defaults.color = '#e2e8f0';
        Chart.defaults.borderColor = 'rgba(164, 175, 105, 0.33)';

        createChart('serviceChart', {
            type: 'pie',
            data: { labels: Object.keys(serviceData), datasets: [{ data: Object.values(serviceData), backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'] }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });

        createChart('paymentChart', {
            type: 'pie',
            data: { labels: Object.keys(paymentData), datasets: [{ data: Object.values(paymentData), backgroundColor: ['#e74c3c', '#2ecc71', '#3498db', '#f1c40f'] }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });

        createChart('incomeChart', {
            type: 'line',
            data: { labels: incomeDates, datasets: [{ label: 'درآمد (تومان)', data: incomeValues, borderColor: '#28a745', backgroundColor: 'rgba(40,167,69,0.1)', borderWidth: 2, fill: true, tension: 0.3 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { tooltip: { callbacks: { label: function (ctx) { return Number(ctx.raw || 0).toLocaleString('fa-IR') + ' تومان'; } } } },
                scales: { y: { beginAtZero: true, ticks: { callback: function (value) { return Number(value).toLocaleString('fa-IR'); } } } }
            }
        });

        const hourlyLabels = Array.from({ length: 24 }, function (_, index) {
            return index.toString().padStart(2, '0') + ':00';
        });

        createChart('hourlyChart', {
            type: 'bar',
            data: { labels: hourlyLabels, datasets: [{ label: 'تعداد خودرو', data: hourlyData, backgroundColor: '#007bff' }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, title: { display: true, text: 'تعداد' } } } }
        });

        createChart('weekChart', {
            type: 'bar',
            data: { labels: weekLabels, datasets: [{ label: 'تعداد ورودی', data: weekData, backgroundColor: '#5f27cd' }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'تعداد خودرو' } },
                    x: { ticks: { autoSkip: false, rotation: 30, maxRotation: 45, font: { size: 11 } } }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            title: function (ctx) { return 'تاریخ: ' + ctx[0].label; },
                            label: function (ctx) { return 'تعداد: ' + ctx.raw; }
                        }
                    }
                }
            }
        });
    }

    window.renderDashboardCharts = renderDashboardCharts;
    document.addEventListener('DOMContentLoaded', renderDashboardCharts);
})();
