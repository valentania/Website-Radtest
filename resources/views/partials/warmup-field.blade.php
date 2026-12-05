<div class="card" id="warmup-card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">H</div>
        <div>
            <h2>Warm-up <span class="opt">(Optional)</span></h2>
            <p>Seconds at the start whose results are not counted</p>
        </div>
    </div>
    <label>
        Warm-up (seconds)
        <input type="number" id="f-warmup" name="warmup_seconds" min="0" max="60" value="{{ old('warmup_seconds') }}" placeholder="e.g. 15">
        @error('warmup_seconds') <div class="error">{{ $message }}</div> @enderror
    </label>
    <div class="hint" id="warmup-hint">The test runs for the warm-up time plus the duration. Requests during the warm-up are sent but left out of the results, so a cold cache or connection pool does not make the target look slower than it is.</div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var w = document.getElementById('f-warmup');
        var t = document.getElementById('f-type');
        var h = document.getElementById('warmup-hint');
        var base = h.textContent;
        function sync() {
            var staged = t && t.value !== '';
            w.disabled = staged;
            h.textContent = staged ? 'Not used with a Load Profile, because its stages already set how the load rises.' : base;
        }
        if (t) { t.addEventListener('change', sync); }
        sync();
    });
</script>
