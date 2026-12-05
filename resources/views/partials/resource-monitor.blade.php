<section class="card" style="margin-bottom:24px;">
    <h2 class="h2" style="margin:0 0 4px;">Worker Machine Resources</h2>
    <p class="muted" style="margin:0 0 14px;">This machine runs the load tester. In local tests the target runs here too, so the numbers are shared.</p>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px;">
        <div><div class="stat-label">CPU</div><div class="stat-number" id="rs-cpu" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Memory</div><div class="stat-number" id="rs-ram" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Network in</div><div class="stat-number" id="rs-rx" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Network out</div><div class="stat-number" id="rs-tx" style="font-size:24px;">-</div></div>
    </div>
    <div id="rs-warn" class="status-note note-pending" style="display:none; margin:14px 0 0;"><strong>CPU is above 80%.</strong> The load tester may be limiting the load, so results can understate what the target can handle.</div>
    <p class="muted" style="margin:10px 0 0;">Network excludes loopback, so it stays near zero when the target is on this same machine.</p>
</section>
<script>
    (function () {
        var url = @json(route('resource.status'));
        function rate(b) {
            if (b === null || b === undefined) return null;
            return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB/s' : (b / 1024).toFixed(1) + ' KB/s';
        }
        function tick() {
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.available) { document.getElementById('rs-cpu').textContent = 'n/a'; return; }
                    if (d.cpu !== null) document.getElementById('rs-cpu').textContent = d.cpu + '%';
                    if (d.ram_total_mb) document.getElementById('rs-ram').textContent = d.ram_used_mb + ' / ' + d.ram_total_mb + ' MB';
                    if (d.rx !== null) { document.getElementById('rs-rx').textContent = rate(d.rx); document.getElementById('rs-tx').textContent = rate(d.tx); }
                    if (d.cpu !== null) document.getElementById('rs-warn').style.display = d.warn ? 'block' : 'none';
                })
                .catch(function () {});
        }
        tick();
        setInterval(tick, 5000);
    })();
</script>
