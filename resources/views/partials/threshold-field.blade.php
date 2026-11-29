<div class="card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">2</div>
        <div>
            <h2>Thresholds <span class="opt">(Optional)</span></h2>
            <p>The test is marked PASSED only if every rule you set is met</p>
        </div>
    </div>
    <div class="two-cols">
        <label>
            Max p95 response time (ms)
            <input type="number" name="threshold_p95_ms" min="1" max="60000" value="{{ old('threshold_p95_ms') }}" placeholder="e.g. 800">
            @error('threshold_p95_ms') <div class="error">{{ $message }}</div> @enderror
        </label>
        <label>
            Max error rate (%)
            <input type="number" name="threshold_error_pct" min="0" max="100" step="0.01" value="{{ old('threshold_error_pct') }}" placeholder="e.g. 1">
            @error('threshold_error_pct') <div class="error">{{ $message }}</div> @enderror
        </label>
    </div>
    <div class="hint">Leave empty for no rule. Only completed tests are judged.</div>
</div>
