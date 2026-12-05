<span class="ws" title="Queue worker status"><i id="ws-dot"></i><span id="ws-label">Worker...</span></span>
<style>
    .ws { display: flex; align-items: center; gap: 7px; font-size: 12px; color: var(--text-muted); padding: 5px 12px; border: 1px solid var(--border); border-radius: 999px; background: var(--card); white-space: nowrap; }
    .ws i { width: 8px; height: 8px; border-radius: 50%; background: #94A3B8; display: inline-block; }
    @media (max-width: 700px) { #ws-label { display: none; } }
</style>
<script>
    (function () {
        var colors = { idle: '#22C55E', busy: '#3B82F6', queue: '#F59E0B', offline: '#EF4444', unknown: '#94A3B8' };
        var url = @json(route('worker.status'));
        function tick() {
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    document.getElementById('ws-dot').style.background = colors[d.state] || colors.unknown;
                    document.getElementById('ws-label').textContent = d.label;
                })
                .catch(function () {});
        }
        tick();
        setInterval(tick, 10000);
    })();
</script>
