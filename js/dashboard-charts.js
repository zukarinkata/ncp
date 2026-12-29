(function () {
    const chartInstances = {};

    function getCssVar(name, fallback) {
        try {
            const value = getComputedStyle(document.documentElement).getPropertyValue(name);
            return value && value.trim() ? value.trim() : fallback;
        } catch (error) {
            return fallback;
        }
    }

    function getChartPalette() {
        return {
            text: getCssVar('--chart-text', '#e2e8f0'),
            grid: getCssVar('--chart-grid', 'rgba(164, 175, 105, 0.33)'),
            income: getCssVar('--chart-income', '#28a745'),
            incomeBg: getCssVar('--chart-income-bg', 'rgba(40, 167, 69, 0.12)'),
            hourly: getCssVar('--chart-hourly', '#007bff'),
            week: getCssVar('--chart-week', '#5f27cd'),
            error: getCssVar('--danger-color', '#fca5a5')
        };
    }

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
            existingError.style.color = getChartPalette().error;
            return;
        }

        const error = document.createElement('div');
        error.className = 'chart-error';
        error.style.color = getChartPalette().error;
        error.style.fontSize = '0.95rem';
        error.style.padding = '18px 0';
        error.style.textAlign = 'center';
        error.textContent = message;
        canvas.parentElement.appendChild(error);
    }

    function destroyCharts() {
        Object.keys(chartInstances).forEach(function (canvasId) {
            try {
                chartInstances[canvasId].destroy();
            } catch (error) {
                // ignore
            }
            delete chartInstances[canvasId];
        });
    }

    function createChart(canvasId, config) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const context = canvas.getContext('2d');
        if (!context) {
            showChartError(canvasId, 'بوم نمودار قابل بارگذاری نیست.');
            return;
        }

        if (chartInstances[canvasId]) {
            try {
                chartInstances[canvasId].destroy();
            } catch (error) {
                // ignore
            }
            delete chartInstances[canvasId];
        }

        chartInstances[canvasId] = new Chart(context, config);
    }

    function renderDashboardCharts(force) {
        const root = document.getElementById('dashboard-charts-root');
        if (!root) return;
        if (!force && root.dataset.rendered === 'true') return;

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
        const palette = getChartPalette();

        root.dataset.rendered = 'true';
        destroyCharts();

        Chart.defaults.color = palette.text;
        Chart.defaults.borderColor = palette.grid;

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
            data: { labels: incomeDates, datasets: [{ label: 'درآمد (تومان)', data: incomeValues, borderColor: palette.income, backgroundColor: palette.incomeBg, borderWidth: 2, fill: true, tension: 0.3 }] },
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
            data: { labels: hourlyLabels, datasets: [{ label: 'تعداد خودرو', data: hourlyData, backgroundColor: palette.hourly }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, title: { display: true, text: 'تعداد' } } } }
        });

        createChart('weekChart', {
            type: 'bar',
            data: { labels: weekLabels, datasets: [{ label: 'تعداد ورودی', data: weekData, backgroundColor: palette.week }] },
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
    document.addEventListener('DOMContentLoaded', function () { renderDashboardCharts(); });
    document.addEventListener('ncp:themechange', function () {
        if (document.getElementById('dashboard-charts-root')) {
            renderDashboardCharts(true);
        }
    });
})();
