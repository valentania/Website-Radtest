<section class="card" id="live" style="margin-bottom:24px;">
    <div style="display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:8px;">
        <h2 class="h2" style="margin:0;">Live Progress</h2>
        <span class="muted" id="lv-time">Waiting for the engine...</span>
    </div>
    <div style="background:var(--border); border-radius:999px; height:12px; margin:14px 0 6px; overflow:hidden;">
        <div id="lv-bar" style="background:var(--primary); height:100%; width:0%; transition:width .6s;"></div>
    </div>
    <div id="lv-pct" style="font-weight:600;">0%</div>
    <div id="lv-stage" class="muted" style="margin:2px 0 16px; min-height:18px;"></div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:14px;">
        <div><div class="stat-label">Active Users</div><div class="stat-number" id="lv-active" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Current RPS</div><div class="stat-number" id="lv-rps" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Total Requests</div><div class="stat-number" id="lv-total" style="font-size:24px;">-</div></div>
        <div><div class="stat-label">Live Error Rate</div><div class="stat-number" id="lv-err" style="font-size:24px;">-</div></div>
    </div>
    <div style="margin-top:16px;"><div class="stat-label">Event Log</div><div id="lv-events" style="max-height:160px; overflow:auto; font-size:13px; margin-top:6px;"></div></div>
</section>
<script>
    (function () {
        var url = @json(route('stress-tests.progress', $test));
        function mmss(s) { return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); }
        function stageText(g) {
            var move = g.from === g.target ? 'hold at ' + g.target + ' users' : g.from + ' to ' + g.target + ' users';
            return 'Stage ' + g.index + ' of ' + g.total + ': ' + move + ' (' + g.left + ' s left)';
        }
        function renderEvents(list) {
            var box = document.getElementById('lv-events');
            if (!box || !Array.isArray(list)) return;
            box.textContent = '';
            list.slice(-12).forEach(function (e) {
                var row = document.createElement('div');
                row.textContent = mmss(e.t) + '  ' + e.m;
                box.appendChild(row);
            });
            box.scrollTop = box.scrollHeight;
        }
        function tick() {
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.status !== 'running') { window.location.reload(); return; }
                    var p = d.progress;
                    if (!p) return;
                    document.getElementById('lv-bar').style.width = p.percent + '%';
                    document.getElementById('lv-pct').textContent = p.percent + '%';
                    document.getElementById('lv-time').textContent = mmss(p.elapsed) + ' / ' + mmss(p.duration) + ' (remaining ' + mmss(p.remaining) + ')';
                    document.getElementById('lv-stage').textContent = p.in_warmup
                        ? 'Warm-up: ' + (p.warmup - p.elapsed) + ' s left (not counted in the results)'
                        : (p.stage ? stageText(p.stage) : '');
                    document.getElementById('lv-active').textContent = p.active;
                    document.getElementById('lv-rps').textContent = p.rps;
                    document.getElementById('lv-total').textContent = p.total.toLocaleString();
                    document.getElementById('lv-err').textContent = p.error_rate + '%';
                    renderEvents(d.events);
                })
                .catch(function () {});
        }
        tick();
        setInterval(tick, 5000);
    })();
</script>
