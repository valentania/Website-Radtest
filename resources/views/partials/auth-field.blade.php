<div class="card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">A</div>
        <div>
            <h2>Authorization & Headers <span class="opt">(Optional)</span></h2>
            <p>Needed when the target page requires a login token or cookie</p>
        </div>
    </div>

    <div class="two-cols">
        <label>
            Authorization
            <select name="auth_type" id="f-auth">
                <option value="none" @selected(old('auth_type', 'none') === 'none')>None</option>
                <option value="bearer" @selected(old('auth_type') === 'bearer')>Bearer Token</option>
            </select>
            @error('auth_type') <div class="error">{{ $message }}</div> @enderror
        </label>
        <label id="auth-token-wrap">
            Bearer token
            <input type="password" name="auth_token" value="{{ old('auth_token') }}" autocomplete="off" placeholder="Paste the token">
            <div class="hint">Stored encrypted. Shown only partly after saving.</div>
            @error('auth_token') <div class="error">{{ $message }}</div> @enderror
        </label>
    </div>

    <label>
        Cookie
        <input type="password" name="cookie" value="{{ old('cookie') }}" autocomplete="off" placeholder="e.g. session=abc123">
        <div class="hint">Stored encrypted. Sent as a Cookie header.</div>
        @error('cookie') <div class="error">{{ $message }}</div> @enderror
    </label>

    <div style="font-size:13px; font-weight:500; margin:6px 0 8px;">Extra headers</div>
    <div id="hdr-rows"></div>
    <button type="button" class="btn-outline" id="add-hdr">+ Add Header</button>
    <div class="hint" style="margin-top:6px;">Up to 10. Host, Content-Length, Connection, Authorization, and Cookie cannot be set here.</div>
    @error('headers') <div class="error">{{ $message }}</div> @enderror
</div>
<script>
    (function () {
        var sel = document.getElementById('f-auth');
        var wrap = document.getElementById('auth-token-wrap');
        function sync() { wrap.style.display = sel.value === 'bearer' ? 'block' : 'none'; }
        sel.addEventListener('change', sync);
        sync();

        var rows = document.getElementById('hdr-rows');
        var idx = 0;
        function addRow(n, v) {
            if (rows.children.length >= 10) return;
            var i = idx++;
            var row = document.createElement('div');
            row.className = 'param-row';
            var a = document.createElement('input');
            a.type = 'text'; a.name = 'headers[' + i + '][name]'; a.placeholder = 'e.g. X-Api-Key'; a.maxLength = 100; a.value = n || '';
            var b = document.createElement('input');
            b.type = 'text'; b.name = 'headers[' + i + '][value]'; b.placeholder = 'value'; b.maxLength = 1000; b.value = v || '';
            var x = document.createElement('button');
            x.type = 'button'; x.className = 'x-btn'; x.title = 'Remove header'; x.textContent = '\u00d7';
            x.addEventListener('click', function () { row.remove(); });
            row.append(a, b, x);
            rows.appendChild(row);
        }
        document.getElementById('add-hdr').addEventListener('click', function () { addRow(); });

        var old = @json(old('headers', []));
        if (Array.isArray(old)) { old.forEach(function (h) { addRow(h.name, h.value); }); }
    })();
</script>
