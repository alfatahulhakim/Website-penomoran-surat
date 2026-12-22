

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();

document.querySelectorAll('canvas[data-labels]').forEach((canvas) => {
    const labels = JSON.parse(canvas.dataset.labels);
    const values = JSON.parse(canvas.dataset.values);
    const isLine = canvas.dataset.chart === 'line';
    const fill = isLine ? 'rgba(234, 179, 8, .14)' : 'rgba(37, 99, 235, .85)';
    const stroke = isLine ? '#ca8a04' : '#1d4ed8';

    new Chart(canvas, {
        type: isLine ? 'line' : 'bar',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: fill,
                borderColor: stroke,
                borderWidth: isLine ? 2 : 0,
                borderRadius: isLine ? 0 : 6,
                maxBarThickness: 34,
                pointRadius: isLine ? 3 : 0,
                pointHoverRadius: isLine ? 5 : 0,
                pointBackgroundColor: '#fff',
                pointBorderColor: stroke,
                pointBorderWidth: 2,
                tension: .42,
                fill: isLine,
            }],
        },
        options: {
            maintainAspectRatio: false,
            animation: { duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 400, easing: 'easeOutQuart' },
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    displayColors: false,
                    padding: 10,
                    backgroundColor: '#102b54',
                    titleFont: { family: 'Plus Jakarta Sans', size: 12, weight: '600' },
                    bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                    callbacks: { label: (context) => `${context.parsed.y} surat` },
                },
            },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { color: '#64748b', font: { family: 'Plus Jakarta Sans', size: 10 }, maxRotation: 0, autoSkip: false } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#e2e8f0', drawTicks: false }, ticks: { color: '#64748b', precision: 0, padding: 8, font: { family: 'Plus Jakarta Sans', size: 10 } } },
            },
        },
    });
});

document.querySelectorAll('[data-count]').forEach((element) => {
    const end = Number(element.dataset.count);
    const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 450;

    if (!duration || end === 0) {
        element.textContent = new Intl.NumberFormat('id-ID').format(end);
        return;
    }

    const start = performance.now();
    const animateCount = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - ((1 - progress) ** 4);
        element.textContent = new Intl.NumberFormat('id-ID').format(Math.round(end * eased));
        if (progress < 1) {
            requestAnimationFrame(animateCount);
        }
    };

    requestAnimationFrame(animateCount);
});

document.addEventListener('keydown', (event) => {
    if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
        event.preventDefault();
        document.querySelector('.topbar-search input')?.focus();
    }
});
