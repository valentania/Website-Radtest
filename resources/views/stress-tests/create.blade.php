@extends('layouts.app')

@section('title', 'Create New Test - RADTEST')

@section('content')
    @php
        $oldParams = old('params', []);
        $oldParams = is_array($oldParams) ? array_values($oldParams) : [];
    @endphp

    <style>
        .form-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; margin-top: 24px; align-items: start; }
        .section-head { display: flex; align-items: center; gap: 14px; margin-bottom: 20px; }
        .step { width: 38px; height: 38px; border-radius: 50%; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; flex-shrink: 0; }
        .section-head h2 { margin: 0; font-size: 18px; font-weight: 600; }
        .section-head p { margin: 2px 0 0; font-size: 13px; color: var(--text-muted); }
        .form-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 20px; }
        .req { color: var(--error); }
        .opt { font-size: 13px; font-weight: 400; color: var(--text-muted); }
        .sub-card { border: 1px solid var(--border); border-radius: 12px; padding: 16px; }
        .sub-card h3 { margin: 0 0 12px; font-size: 14px; font-weight: 600; }
        .two-cols { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .param-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 8px; margin-bottom: 8px; align-items: center; }
        .param-row input { margin-top: 0; }
        .x-btn { border: 1px solid var(--border); background: var(--card); color: var(--text-muted); border-radius: 8px; width: 34px; height: 38px; cursor: pointer; font-size: 16px; }
        .x-btn:hover { color: var(--error); border-color: var(--error); }
        .btn-outline { background: var(--card); color: var(--primary); border: 1px solid var(--primary); padding: 8px 14px; border-radius: 10px; cursor: pointer; font: inherit; font-size: 13px; font-weight: 500; }
        .btn-outline:hover { background: var(--primary-light); }
        textarea { width: 100%; padding: 11px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font: inherit; font-size: 13px; resize: vertical; margin-top: 0; }
        textarea:focus { outline: 2px solid var(--primary-light); border-color: var(--primary); }
        textarea:disabled, select:disabled { background: var(--bg); cursor: not-allowed; opacity: 0.7; }
        .rate-wrap { display: flex; max-width: 360px; }
        .rate-wrap input { margin-top: 0; border-top-right-radius: 0; border-bottom-right-radius: 0; }
        .rate-unit { display: flex; align-items: center; padding: 0 14px; border: 1px solid #CBD5E1; border-left: 0; border-radius: 0 10px 10px 0; background: var(--bg); font-size: 13px; color: var(--text-muted); white-space: nowrap; }
        .summary-row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 14px; }
        .summary-row span:last-child { font-weight: 500; text-align: right; word-break: break-all; }
        .check-list { list-style: none; padding: 0; margin: 14px 0; font-size: 14px; }
        .check-list li { display: flex; align-items: center; gap: 10px; padding: 6px 0; color: var(--text-muted); }
        .check-list li.ok { color: var(--text); }
        .dot { width: 18px; height: 18px; border-radius: 50%; border: 2px solid var(--border); flex-shrink: 0; }
        .ok .dot { background: var(--success); border-color: var(--success); }
        .status-box { text-align: center; padding: 12px; border-radius: 10px; font-size: 14px; font-weight: 500; background: var(--primary-light); color: var(--primary-dark); }
        .status-box.ready { background: #DCFCE7; color: #15803D; }
        .actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; }
        @media (max-width: 1100px) { .form-layout { grid-template-columns: 1fr; } }
        @media (max-width: 800px) { .form-grid-3, .two-cols { grid-template-columns: 1fr; } }
    </style>

    <h1 class="page-title">Create New Test</h1>
    <p class="page-subtitle">Configure your stress test before execution</p>

    <form method="POST" action="{{ route('stress-tests.store') }}">
        @include('partials.form-errors')
        @csrf

        <div class="form-layout">
            <div>
                {{-- Section 1 --}}
                <div class="card">
                    <div class="section-head">
                        <div class="step">1</div>
                        <div><h2>Basic Information</h2></div>
                    </div>
    <div style="margin-bottom:20px;">
    <label style="display:block; margin-bottom:8px; font-weight:600;">
        Test Type
    </label>

    <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <label style="display:flex; align-items:center; gap:8px;">
            <input type="radio" name="url_mode" value="single"
                @checked(old('url_mode', 'single') === 'single')>
            Single URL
        </label>

        <label style="display:flex; align-items:center; gap:8px;">
            <input type="radio" name="url_mode" value="multi"
                @checked(old('url_mode') === 'multi')>
            Multi-URL
        </label>
    </div>

    <div class="hint">
        Single URL tests one endpoint. Multi-URL tests up to 5 endpoints in parallel.
    </div>
</div>

                    <div class="form-grid">
                        <label>
                            Test Name <span class="req">*</span>
                            <input type="text" id="f-name" name="name" value="{{ old('name') }}" placeholder="Enter test name">
                            @error('name') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label id="single-url-field">
                            Target URL <span class="req">*</span>
                            <input type="url" id="f-url" name="target_url" value="{{ old('target_url', 'http://127.0.0.1:8000') }}" placeholder="https://example.com">
                            <div class="hint">Only use websites you own or have permission to test.</div>
                            @error('target_url') <div class="error">{{ $message }}</div> @enderror
                        </label>
                    </div>

                    <div class="form-grid-3">
                        <label id="single-method-field">
                            HTTP Method <span class="req">*</span>
                            <select id="f-method" name="method">
                                <option value="GET" @selected(old('method', $defaults['method']) === 'GET')>GET</option>
                                <option value="POST" @selected(old('method', $defaults['method']) === 'POST')>POST</option>
                            </select>
                            @error('method') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>
                            Virtual Users <span class="req">*</span>
                            <input type="number" id="f-users" name="virtual_users" value="{{ old('virtual_users', $defaults['users']) }}" min="1" max="{{ (int) config('engine.max_virtual_users') }}">
                            <div class="hint">1 - {{ (int) config('engine.max_virtual_users') }}</div>
                            @error('virtual_users') <div class="error">{{ $message }}</div> @enderror
                        </label>

                        <label>
                            Ramp-up (seconds) <span class="req">*</span>
                            <input type="number" id="f-ramp" name="ramp_up_seconds" value="{{ old('ramp_up_seconds', $defaults['ramp']) }}" min="0" max="3600">
                            <div class="hint">Time to ramp users up gradually</div>
                            @error('ramp_up_seconds') <div class="error">{{ $message }}</div> @enderror
                        </label>
                    </div>

                    <div class="form-grid-3">
                        <label>
                            Duration (seconds) <span class="req">*</span>
                            <input type="number" id="f-duration" name="duration_seconds" value="{{ old('duration_seconds', $defaults['duration']) }}" min="1" max="3600">
                            <div class="hint">1 - 3600</div>
                            @error('duration_seconds') <div class="error">{{ $message }}</div> @enderror
                        </label>
                    </div>
                </div>
        {{-- Multi URL Configuration --}}
                <div class="card" id="multi-url-section" style="display:none; margin-top:20px;">
                    <div class="section-head">
                        <div class="step">2</div>
                        <div>
                            <h2>Multi-URL Configuration</h2>
                            <p>Configure up to 5 target URLs to run in parallel.</p>
                        </div>
                    </div>

                    <div id="multi-url-list"></div>

                    <button type="button" class="btn-outline" id="add-url">
                        + Add Target URL
                    </button>

                    <div class="hint" style="margin-top:10px;">
                        Each target URL will receive its own Virtual Users and Request Rate configuration.
                    </div>
                </div>

                <div id="single-auth-section">
                    @include('partials.auth-field')
                </div>

                @include('partials.think-field')
                @include('partials.warmup-field')

                <div id="single-environment-section">
                    @include('partials.environment-field')
                </div>
                @include('partials.mode-field')
                @include('partials.stages-field')
                @include('partials.threshold-field')

                {{-- Section 2 --}}
                <div class="card" id="single-request-section" style="margin-top:20px;">
                    <div class="section-head">
                        <div class="step">3</div>
                        <div>
                            <h2>Request Configuration <span class="opt">(Optional)</span></h2>
                            <p>Configure the request parameters and body for your test</p>
                        </div>
                    </div>

                    <div class="two-cols">
                        <div class="sub-card">
                            <h3>Request Parameters</h3>
                            <div id="param-list"></div>
                            <button type="button" class="btn-outline" id="add-param">+ Add Parameter</button>
                            <div class="hint" style="margin-top:8px;">Sent as a query string (?name=value). Maximum 20.</div>
                            @foreach ($errors->get('params.*') as $msgs)
                                @foreach ($msgs as $m) <div class="error">{{ $m }}</div> @endforeach
                            @endforeach
                            @error('params') <div class="error">{{ $message }}</div> @enderror
                        </div>

                        <div class="sub-card">
                            <h3>Request Body</h3>
                            <textarea id="f-body" name="request_body" rows="6" placeholder='Enter request body (JSON or text)...'>{{ old('request_body') }}</textarea>
                            <select id="f-body-type" name="body_type" style="margin-top:10px;">
                                <option value="json" @selected(old('body_type', 'json') === 'json')>JSON</option>
                                <option value="text" @selected(old('body_type') === 'text')>Text</option>
                            </select>
                            <div class="hint" id="body-hint" style="margin-top:8px;">The body is only available for the POST method.</div>
                            @error('request_body') <div class="error">{{ $message }}</div> @enderror
                            @error('body_type') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                {{-- Section 3 --}}
                <div class="card" style="margin-top:20px;">
                    <div class="section-head">
                        <div class="step">4</div>
                        <div>
                            <h2>Request Rate <span class="opt">(Optional)</span></h2>
                            <p>Set request limit if needed. Leave empty for no limit</p>
                        </div>
                    </div>

                    <div class="rate-wrap">
                        <input type="number" id="f-rate" name="request_rate" value="{{ old('request_rate') }}" min="1" max="1000" placeholder="e.g. 100">
                        <span class="rate-unit">requests/second</span>
                    </div>
                    <div class="hint" id="rate-hint" style="margin-top:6px;">1 - 1000. Caps the number of requests per second for the whole test.</div>
                    @error('request_rate') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Panel Test Summary --}}
            <aside class="card">
                <h2 style="margin:0 0 12px; font-size:18px; font-weight:600;">Test Summary</h2>

                <div class="summary-row"><span>Test Name</span><span id="s-name">-</span></div>
                <div class="summary-row"><span>Target URL</span><span id="s-url">-</span></div>
                <div class="summary-row"><span>HTTP Method</span><span id="s-method">-</span></div>
                <div class="summary-row"><span>Virtual Users</span><span id="s-users">-</span></div>
                <div class="summary-row"><span>Ramp-up</span><span id="s-ramp">-</span></div>
                <div class="summary-row"><span>Duration</span><span id="s-duration">-</span></div>

                <h3 style="margin:16px 0 4px; font-size:14px; font-weight:600;">Request Configuration</h3>
                <div class="summary-row"><span>Parameters</span><span id="s-params">-</span></div>
                <div class="summary-row"><span>Request Body</span><span id="s-body">-</span></div>
                <div class="summary-row"><span>Request Rate</span><span id="s-rate">No limit</span></div>

                <ul class="check-list">
                    <li id="c-name"><span class="dot"></span>Test name entered</li>
                    <li id="c-url"><span class="dot"></span>Target URL valid</li>
                    <li id="c-users"><span class="dot"></span>Virtual users configured</li>
                    <li id="c-ramp"><span class="dot"></span>Ramp-up configured</li>
                    <li id="c-duration"><span class="dot"></span>Duration configured</li>
                </ul>

                <div class="status-box" id="status-box">Configuration incomplete</div>
            </aside>
        </div>

        <div class="actions">
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn">Simpan Konfigurasi</button>
        </div>
    </form>

    <script>
        const $ = (id) => document.getElementById(id);
        const initialParams = @json($oldParams);
        let paramIndex = 0;
    let targetIndex = 0;
    const maxTargets = 5;

    function addTarget() {
        const list = $('multi-url-list');

        if (list.children.length >= maxTargets) {
            alert('Maximum 5 target URLs allowed.');
            return;
            }

            const index = targetIndex++;

            const card = document.createElement('div');
            card.className = 'sub-card';
            card.style.marginBottom = '16px';

    card.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="margin:0;">Target URL ${index + 1}</h3>
            <button type="button" class="x-btn remove-target" title="Remove URL">&times;</button>
        </div>

        <label>
            Target URL *
            <input type="url" name="targets[${index}][url]" required
                placeholder="https://example.com">
        </label>

        <label style="margin-top:12px;">
            HTTP Method *
            <select name="targets[${index}][method]" class="target-method">
                <option value="GET">GET</option>
                <option value="POST">POST</option>
            </select>
        </label>

        <div style="margin-top:16px;">
            <h4>Request Parameters</h4>
            <div class="target-param-list"></div>
            <button type="button" class="btn-outline add-target-param">+ Add Parameter</button>
            <div class="hint">Maximum 20 parameters per URL.</div>
        </div>

        <div style="margin-top:16px;">
            <h4>Request Body</h4>
            <textarea name="targets[${index}][request_body]" class="target-request-body"
                rows="5" placeholder="Enter request body (JSON or text)..."></textarea>
            <select name="targets[${index}][body_type]" class="target-body-type" style="margin-top:10px;">
                <option value="json">JSON</option>
                <option value="text">Text</option>
            </select>
            <div class="hint target-body-hint">The body is only sent when HTTP Method is POST.</div>
        </div>

        <div style="margin-top:16px;">
            <h4>Authorization &amp; Cookie</h4>
            <label>
                Authentication Type
                <select name="targets[${index}][auth_type]" class="target-auth-type">
                    <option value="none">None</option>
                    <option value="bearer">Bearer Token</option>
                </select>
            </label>
            <div class="target-auth-token-wrap" style="display:none; margin-top:10px;">
                <label>
                    Bearer Token
                    <input type="password" name="targets[${index}][auth_token]"
                        placeholder="Enter bearer token">
                </label>
            </div>
            <label style="margin-top:10px;">
                Cookie
                <input type="text" name="targets[${index}][cookie]"
                    placeholder="session=abc123">
            </label>
        </div>

        <div style="margin-top:16px;">
            <h4>Custom Headers</h4>
            <div class="target-header-list"></div>
            <button type="button" class="btn-outline add-target-header">+ Add Header</button>
            <div class="hint">Maximum 10 headers per URL. Use the Authorization and Cookie fields above for those values.</div>
        </div>
    `;

    const paramContainer = card.querySelector('.target-param-list');
    const headerContainer = card.querySelector('.target-header-list');

    card.querySelector('.add-target-param').addEventListener('click', () => {
        addTargetParam(paramContainer, index);
    });

    card.querySelector('.add-target-header').addEventListener('click', () => {
        addTargetHeader(headerContainer, index);
    });

    card.querySelector('.target-auth-type').addEventListener('change', (event) => {
        card.querySelector('.target-auth-token-wrap').style.display =
            event.target.value === 'bearer' ? '' : 'none';
    });

    card.querySelector('.target-method').addEventListener('change', () => {
        syncTargetBodyState(card);
    });

    card.querySelector('.remove-target').addEventListener('click', () => {
        card.remove();
        updateTargetLabels();
        update();
    });

    list.appendChild(card);
    syncTargetBodyState(card);
    updateTargetLabels();
    update();
}

function syncTargetBodyState(card) {
    const isPost = card.querySelector('.target-method').value === 'POST';
    const body = card.querySelector('.target-request-body');
    const type = card.querySelector('.target-body-type');

    body.disabled = !isPost;
    type.disabled = !isPost;
    card.querySelector('.target-body-hint').textContent = isPost
        ? 'The body is sent only for POST requests.'
        : 'The body is only available for the POST method.';
}

function addTargetParam(container, targetIndex) {
    if (container.children.length >= 20) {
        alert('Maximum 20 parameters per URL.');
        return;
    }

    const row = document.createElement('div');
    row.className = 'param-row';

    const name = document.createElement('input');
    name.type = 'text';
    name.placeholder = 'Parameter name';
    name.maxLength = 100;

    const value = document.createElement('input');
    value.type = 'text';
    value.placeholder = 'Parameter value';
    value.maxLength = 500;

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'x-btn';
    remove.textContent = '×';
    remove.title = 'Remove parameter';
    remove.addEventListener('click', () => {
        row.remove();
        reindexTargetRows(container, targetIndex, 'params');
    });

    row.append(name, value, remove);
    container.appendChild(row);
    reindexTargetRows(container, targetIndex, 'params');
}

function addTargetHeader(container, targetIndex) {
    if (container.children.length >= 10) {
        alert('Maximum 10 headers per URL.');
        return;
    }

    const row = document.createElement('div');
    row.className = 'param-row';

    const name = document.createElement('input');
    name.type = 'text';
    name.placeholder = 'Header name';
    name.maxLength = 100;

    const value = document.createElement('input');
    value.type = 'text';
    value.placeholder = 'Header value';
    value.maxLength = 1000;

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'x-btn';
    remove.textContent = '×';
    remove.title = 'Remove header';
    remove.addEventListener('click', () => {
        row.remove();
        reindexTargetRows(container, targetIndex, 'headers');
    });

    row.append(name, value, remove);
    container.appendChild(row);
    reindexTargetRows(container, targetIndex, 'headers');
}

function reindexTargetRows(container, targetIndex, type) {
    Array.from(container.children).forEach((row, rowIndex) => {
        const inputs = row.querySelectorAll('input');
        if (type === 'params') {
            inputs[0].name = `targets[${targetIndex}][params][${rowIndex}][name]`;
            inputs[1].name = `targets[${targetIndex}][params][${rowIndex}][value]`;
        } else {
            inputs[0].name = `targets[${targetIndex}][headers][${rowIndex}][name]`;
            inputs[1].name = `targets[${targetIndex}][headers][${rowIndex}][value]`;
        }
    });
}

function updateTargetLabels() {
    document.querySelectorAll('#multi-url-list .sub-card').forEach((card, index) => {
        card.querySelector('h3').textContent = `Target URL ${index + 1}`;
    });
}
    function syncUrlMode() {
        const mode = document.querySelector('input[name="url_mode"]:checked')?.value || 'single';
        const isMulti = mode === 'multi';

        $('single-url-field').style.display = isMulti ? 'none' : '';
        $('single-method-field').style.display = isMulti ? 'none' : '';
        $('multi-url-section').style.display = isMulti ? '' : 'none';
        $('single-auth-section').style.display = isMulti ? 'none' : '';
        $('single-environment-section').style.display = isMulti ? 'none' : '';
        $('single-request-section').style.display = isMulti ? 'none' : '';

        $('f-url').disabled = isMulti;
        $('f-method').disabled = isMulti;

        // Disable hidden single-URL controls so their values are not submitted in Multi-URL mode.
        ['single-auth-section', 'single-environment-section', 'single-request-section'].forEach((id) => {
            $(id).querySelectorAll('input, select, textarea, button').forEach((control) => {
                control.disabled = isMulti;
            });
        });

        $('rate-hint').textContent = isMulti
            ? '1 - 1000 requests/second for EACH target URL independently.'
            : '1 - 1000. Caps the number of requests per second for the whole test.';

        update();
    }

        function inRange(value, min, max) {
            const n = Number(value);
            return value !== '' && Number.isInteger(n) && n >= min && n <= max;
        }

        function validUrl(value) {
            try {
                const u = new URL(value);
                return u.protocol === 'http:' || u.protocol === 'https:';
            } catch (e) {
                return false;
            }
        }

        function addParam(name = '', value = '') {
            if ($('param-list').querySelectorAll('.param-row').length >= 20) return;

            const i = paramIndex++;
            const row = document.createElement('div');
            row.className = 'param-row';

            const n = document.createElement('input');
            n.type = 'text';
            n.name = 'params[' + i + '][name]';
            n.placeholder = 'e.g. token';
            n.maxLength = 100;
            n.value = name;

            const v = document.createElement('input');
            v.type = 'text';
            v.name = 'params[' + i + '][value]';
            v.placeholder = 'e.g. abcd123';
            v.maxLength = 500;
            v.value = value;

            const x = document.createElement('button');
            x.type = 'button';
            x.className = 'x-btn';
            x.title = 'Remove parameter';
            x.textContent = '\u00d7';
            x.addEventListener('click', () => { row.remove(); update(); });

            n.addEventListener('input', update);
            row.append(n, v, x);
            $('param-list').appendChild(row);
            update();
        }

        function countParams() {
            return Array.from($('param-list').querySelectorAll('.param-row input[name$="[name]"]'))
                .filter((i) => i.value.trim() !== '').length;
        }

        function syncBodyState() {
            const isPost = $('f-method').value === 'POST';
            $('f-body').disabled = !isPost;
            $('f-body-type').disabled = !isPost;
            $('body-hint').textContent = isPost
                ? 'The body is sent as-is. If JSON, its format is validated.'
                : 'The body is only available for the POST method.';
        }

        function update() {
            const name = $('f-name').value.trim();
            const mode = document.querySelector('input[name="url_mode"]:checked')?.value || 'single';
        const isMulti = mode === 'multi';
        const url = $('f-url').value.trim();
        const targetCount = document.querySelectorAll('#multi-url-list .sub-card').length;
            const users = $('f-users').value;
            const ramp = $('f-ramp').value;
            const duration = $('f-duration').value;
            const rate = $('f-rate').value;
            const isPost = $('f-method').value === 'POST';
            const bodyFilled = isPost && $('f-body').value.trim() !== '';
            const params = countParams();

            $('s-name').textContent = name || '-';
            $('s-url').textContent = isMulti
            ? (targetCount > 0 ? targetCount + ' target URLs (parallel)' : '-')
            : (url || '-');

            $('s-method').textContent = isMulti
            ? 'Multiple methods'
            : $('f-method').value;
            $('s-users').textContent = users || '-';
            $('s-ramp').textContent = ramp !== '' ? ramp + ' s' : '-';
            $('s-duration').textContent = duration ? duration + ' s' : '-';
            $('s-params').textContent = params > 0 ? params + ' parameter' : '-';
            $('s-body').textContent = bodyFilled ? $('f-body-type').selectedOptions[0].text : '-';
            $('s-rate').textContent = rate !== '' ? rate + ' req/s' : 'No limit';

            const checks = {
                'c-name': name.length > 0,
                'c-url': isMulti
            ? targetCount >= 1 && targetCount <= 5 &&
              Array.from(document.querySelectorAll('#multi-url-list input[name$="[url]"]'))
                  .every(input => validUrl(input.value.trim()))
            : validUrl(url),
                'c-users': inRange(users, 1, {{ (int) config('engine.max_virtual_users') }}),
                'c-ramp': inRange(ramp, 0, 3600),
                'c-duration': inRange(duration, 1, 3600),
            };

            Object.entries(checks).forEach(([id, ok]) => $(id).classList.toggle('ok', ok));

            const rateOk = rate === '' || inRange(rate, 1, 1000);
            const allOk = Object.values(checks).every(Boolean) && rateOk;
            const box = $('status-box');
            box.classList.toggle('ready', allOk);
            box.textContent = allOk ? 'Configuration ready' : 'Configuration incomplete';
        }

        $('multi-url-list').addEventListener('input', update);
    $('multi-url-list').addEventListener('change', update);
    $('add-param').addEventListener('click', () => addParam());
    $('add-url').addEventListener('click', addTarget);
    document.querySelectorAll('input[name="url_mode"]').forEach((radio) => {
         radio.addEventListener('change', syncUrlMode);
    });
        $('f-method').addEventListener('change', () => { syncBodyState(); update(); });

        ['f-name', 'f-url', 'f-users', 'f-ramp', 'f-duration', 'f-rate', 'f-body', 'f-body-type'].forEach((id) => {
            $(id).addEventListener('input', update);
            $(id).addEventListener('change', update);
        });

        initialParams.forEach((p) => addParam(p.name || '', p.value || ''));
    syncBodyState();
    syncUrlMode();
    update();
    </script>
@endsection
