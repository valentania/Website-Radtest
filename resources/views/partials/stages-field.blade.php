<div class="card" id="stages-card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">P</div>
        <div>
            <h2>Load Profile <span class="opt">(Optional)</span></h2>
            <p>Use a preset or build your own stages</p>
        </div>
    </div>

    <label>
        Test Type
        <select name="test_type" id="f-type">
            <option value="">Fixed (users, ramp-up, and duration above)</option>
            <option value="smoke" @selected(old('test_type') === 'smoke')>Smoke Test</option>
            <option value="average" @selected(old('test_type') === 'average')>Average Load</option>
            <option value="stress" @selected(old('test_type') === 'stress')>Stress Test</option>
            <option value="spike" @selected(old('test_type') === 'spike')>Spike Test</option>
            <option value="soak" @selected(old('test_type') === 'soak')>Soak Test</option>
            <option value="breakpoint" @selected(old('test_type') === 'breakpoint')>Breakpoint</option>
            <option value="custom" @selected(old('test_type') === 'custom')>Custom stages</option>
        </select>
        @error('test_type') <div class="error">{{ $message }}</div> @enderror
    </label>
    <div class="hint" id="type-hint" style="margin:-8px 0 12px;"></div>

    <div id="stages-box" style="display:none;">
        <div class="param-row" style="font-size:12px; color:var(--text-muted);">
            <span>Duration (seconds)</span><span>Target users</span><span style="width:34px;"></span>
        </div>
        <div id="stage-rows"></div>
        <button type="button" class="btn-outline" id="add-stage">+ Add Stage</button>
        <div class="hint" id="stage-sum" style="margin-top:8px;"></div>
        @error('stages') <div class="error">{{ $message }}</div> @enderror
        @foreach ($errors->get('stages.*') as $msgs)
            @foreach ($msgs as $m) <div class="error">{{ $m }}</div> @endforeach
        @endforeach
    </div>
</div>
<script>
    (function () {
        var PRESETS = {
            smoke: [[30, 3], [30, 0]],
            average: [[30, 50], [150, 50], [30, 0]],
            stress: [[30, 20], [60, 60], [60, 100], [30, 0]],
            spike: [[30, 3], [10, 100], [60, 100], [30, 3]],
            soak: [[20, 40], [200, 40], [20, 0]],
            breakpoint: [[1, 25], [29, 25], [1, 50], [29, 50], [1, 75], [29, 75], [1, 100], [29, 100]]
        };
        var HINTS = {
            smoke: 'Very light load to check that the test works and the target answers without errors.',
            average: 'Normal traffic held steady. Looks for slow responses at expected load.',
            stress: 'Load rises in steps to find where the target starts to struggle.',
            spike: 'A sudden jump to high load, then back. Looks for crashes and connection queues.',
            soak: 'Steady load for a longer time. Looks for slowdowns and leaks over time.',
            breakpoint: 'Adds 25 users every 30 seconds up to the limit to find the maximum capacity.',
            custom: 'Build your own stages. Users change gradually toward each stage target.'
        };
        var MAXD = 300, MAXU = 100;
        var sel = document.getElementById('f-type');
        var box = document.getElementById('stages-box');
        var rows = document.getElementById('stage-rows');
        var sum = document.getElementById('stage-sum');
        var hint = document.getElementById('type-hint');
        var fields = [document.getElementById('f-users'), document.getElementById('f-ramp'), document.getElementById('f-duration')];
        var idx = 0;

        function fire(el) { el.dispatchEvent(new Event('input', { bubbles: true })); }

        function sync() {
            var total = 0, peak = 0, n = 0;
            rows.querySelectorAll('.param-row').forEach(function (r) {
                var i = r.querySelectorAll('input');
                var d = parseInt(i[0].value, 10) || 0;
                var t = parseInt(i[1].value, 10) || 0;
                total += d;
                if (t > peak) peak = t;
                n++;
            });
            var active = sel.value !== '';
            box.style.display = active ? 'block' : 'none';
            fields.forEach(function (f) { f.readOnly = active; f.style.opacity = active ? '.6' : ''; });
            if (active) {
                fields[0].value = peak || 1;
                fields[1].value = 0;
                fields[2].value = total || 1;
                fields.forEach(fire);
            }
            var msg = n + ' stages, total ' + total + ' s, peak ' + peak + ' users.';
            var bad = active && (total > MAXD || peak > MAXU || peak < 1);
            if (total > MAXD) msg += ' Total exceeds the ' + MAXD + ' second limit.';
            if (peak > MAXU) msg += ' Peak exceeds the ' + MAXU + ' user limit.';
            sum.textContent = msg;
            sum.style.color = bad ? '#EF4444' : '';
        }

        function touched() {
            if (sel.value && sel.value !== 'custom') sel.value = 'custom';
            hint.textContent = HINTS.custom;
            sync();
        }

        function addRow(d, t) {
            if (rows.children.length >= 20) return;
            var i = idx++;
            var row = document.createElement('div');
            row.className = 'param-row';
            var a = document.createElement('input');
            a.type = 'number'; a.name = 'stages[' + i + '][duration]'; a.min = 1; a.max = MAXD; a.value = d;
            var b = document.createElement('input');
            b.type = 'number'; b.name = 'stages[' + i + '][target]'; b.min = 0; b.max = MAXU; b.value = t;
            var x = document.createElement('button');
            x.type = 'button'; x.className = 'x-btn'; x.title = 'Remove stage'; x.textContent = '\u00d7';
            x.addEventListener('click', function () { row.remove(); touched(); });
            a.addEventListener('input', touched);
            b.addEventListener('input', touched);
            row.append(a, b, x);
            rows.appendChild(row);
        }

        function apply(type) {
            rows.innerHTML = '';
            idx = 0;
            if (PRESETS[type]) {
                PRESETS[type].forEach(function (p) { addRow(p[0], p[1]); });
            } else if (type === 'custom') {
                addRow(30, 10);
                addRow(30, 0);
            }
            hint.textContent = HINTS[type] || 'Users, ramp-up, and duration come from section 1.';
            sync();
        }

        sel.addEventListener('change', function () { apply(sel.value); });
        document.getElementById('add-stage').addEventListener('click', function () { addRow(30, 10); touched(); });

        var oldStages = @json(old('stages', []));
        if (sel.value && Array.isArray(oldStages) && oldStages.length) {
            oldStages.forEach(function (s) { addRow(s.duration, s.target); });
            hint.textContent = HINTS[sel.value] || '';
            sync();
        } else if (sel.value) {
            apply(sel.value);
        } else {
            hint.textContent = 'Users, ramp-up, and duration come from section 1.';
            sync();
        }
    })();
</script>
