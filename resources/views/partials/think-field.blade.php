<div class="card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">W</div>
        <div>
            <h2>Think Time <span class="opt">(Optional)</span></h2>
            <p>Random pause between a user's requests, like a real visitor reading the page</p>
        </div>
    </div>
    <div class="two-cols">
        <label>
            Minimum (ms)
            <input type="number" name="think_min_ms" min="0" max="60000" value="{{ old('think_min_ms') }}" placeholder="e.g. 1000">
            @error('think_min_ms') <div class="error">{{ $message }}</div> @enderror
        </label>
        <label>
            Maximum (ms)
            <input type="number" name="think_max_ms" min="0" max="60000" value="{{ old('think_max_ms') }}" placeholder="e.g. 3000">
            @error('think_max_ms') <div class="error">{{ $message }}</div> @enderror
        </label>
    </div>
<div class="hint">The pause is not counted in response time, but it lowers throughput. It does not apply to Arrival-Rate. You can also use <code>@{{randomInt}}</code> and <code>@{{uuid}}</code> in parameter values, the request body, and header values so requests are not identical. In a JSON body, put them inside quotes.</div>
</div>
