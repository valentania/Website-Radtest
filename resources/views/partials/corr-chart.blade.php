@if (! empty($series) && ! empty(array_filter($series['users'] ?? [], fn ($x) => $x !== null)))
<section class="card" style="margin-top:24px;">
    <h2 class="h2">Correlation: Users, Response Time, Throughput</h2>
    <div style="height:300px;"><canvas id="chart-corr"></canvas></div>
    <p class="muted" style="margin-top:10px;">Users is the highest number of concurrent users seen in each interval. Use it to see where response time rises or throughput stops growing as users increase.</p>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var s = @json($series);
        new Chart(document.getElementById('chart-corr'), {
            type: 'line',
            data: {
                labels: s.labels,
                datasets: [
                    { label: 'Users', data: s.users, borderColor: '#6366F1', borderDash: [6, 4], tension: 0.2, pointRadius: 0, yAxisID: 'y2' },
                    { label: 'Avg response (ms)', data: s.avg, borderColor: '#3B82F6', tension: 0.3, pointRadius: 0, yAxisID: 'y' },
                    { label: 'Throughput (req/s)', data: s.throughput, borderColor: '#22C55E', tension: 0.3, pointRadius: 0, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { title: { display: true, text: 'Seconds since test start' } },
                    y: { beginAtZero: true, position: 'left', title: { display: true, text: 'ms' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'req/s' } },
                    y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, offset: true, title: { display: true, text: 'users' } }
                }
            }
        });
    })();
</script>
@endif
