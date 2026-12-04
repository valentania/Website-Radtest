<div class="card" id="mode-card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">M</div>
        <div>
            <h2>Execution Mode <span class="opt">(Optional)</span></h2>
            <p>Choose how the load is generated</p>
        </div>
    </div>
    <label>
        Mode
        <select name="mode" id="f-mode">
            <option value="vu" @selected(old('mode', 'vu') === 'vu')>VU-Based (set the number of users)</option>
            <option value="rate" @selected(old('mode') === 'rate')>Arrival-Rate (set the target requests per second)</option>
        </select>
        @error('mode') <div class="error">{{ $message }}</div> @enderror
    </label>
    <div class="hint" id="mode-hint"></div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var s = document.getElementById('f-mode');
        var h = document.getElementById('mode-hint');
        var type = document.getElementById('f-type');
        function sync() {
            var staged = type && type.value !== '';
            s.disabled = staged;
            if (staged) {
                h.textContent = 'A Load Profile is selected, so users follow its stages and this mode does not apply.';
                return;
            }
            h.textContent = s.value === 'rate'
                ? 'Arrival-Rate: Request Rate (section 3) is required and is the target. Virtual Users becomes the maximum number of simultaneous requests. If that limit is reached, the report warns that the target was not met. Think time does not apply.'
                : 'VU-Based: each user sends the next request after the previous one finishes. Request Rate is only an optional upper limit, so the real rate can be lower (about users divided by response time).';
        }
        s.addEventListener('change', sync);
        if (type) { type.addEventListener('change', sync); }
        sync();
    });
</script>
