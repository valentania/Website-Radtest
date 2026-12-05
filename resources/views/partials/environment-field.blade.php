@php $envs = \App\Models\Environment::where('user_id', auth()->id())->orderBy('name')->get(); @endphp
<div class="card" style="margin-top:20px;">
    <div class="section-head">
        <div class="step">E</div>
        <div>
            <h2>Environment Preset <span class="opt">(Optional)</span></h2>
            <p>Fill the target from a saved environment</p>
        </div>
    </div>
    <label>
        Preset
        <select name="environment_id" id="f-env">
            <option value="">None</option>
            @foreach ($envs as $e)
                <option value="{{ $e->id }}" data-url="{{ $e->base_url }}" data-token="{{ $e->token ? '1' : '' }}" @selected((string) old('environment_id') === (string) $e->id)>{{ $e->name }}</option>
            @endforeach
        </select>
    </label>
    <div class="hint" id="env-hint">Choosing a preset fills Target URL with its Base URL. Add a path after it if you need one.</div>
    <a href="{{ route('environments') }}" style="font-size:13px; color:var(--primary); text-decoration:none;">Manage presets</a>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var s = document.getElementById('f-env');
        var u = document.getElementById('f-url');
        var h = document.getElementById('env-hint');
        s.addEventListener('change', function () {
            var o = s.options[s.selectedIndex];
            if (!o.value) { return; }
            u.value = o.dataset.url;
            u.dispatchEvent(new Event('input', { bubbles: true }));
            h.textContent = o.dataset.token
                ? 'This preset has a token. It is sent as the Bearer token unless you choose another Authorization or fill a Cookie.'
                : 'Target URL was filled from the preset.';
        });
    });
</script>
