@extends('layouts.app')

@section('title', 'Environment Presets - RADTEST')

@section('content')
    <h1 class="page-title">Environment Presets</h1>
    <p class="page-subtitle">Save a Base URL (and an optional token) for Local, Staging, or Production and pick it when creating a test.</p>

    <section class="card" style="margin-top:24px; max-width:760px;">
        <h2 class="h2">New preset</h2>
        <form method="POST" action="{{ route('environments.store') }}">
            @csrf
            <label>Name
                <input type="text" name="name" value="{{ old('name') }}" maxlength="50" placeholder="e.g. Local" required>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </label>
            <label>Base URL
                <input type="url" name="base_url" value="{{ old('base_url') }}" placeholder="http://127.0.0.1:8000" required>
                <div class="hint">For now only 127.0.0.1 and localhost can be tested, whatever the preset says.</div>
                @error('base_url') <div class="error">{{ $message }}</div> @enderror
            </label>
            <label>Bearer token (optional)
                <input type="password" name="token" autocomplete="off" placeholder="Stored encrypted, never shown again">
                @error('token') <div class="error">{{ $message }}</div> @enderror
            </label>
            <button type="submit" class="btn">Save preset</button>
        </form>
    </section>

    <section class="card" style="margin-top:24px; max-width:760px;">
        <h2 class="h2">Saved presets</h2>
        @if ($envs->isEmpty())
            <div class="empty">No presets yet.</div>
        @else
            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead><tr><th>Name</th><th>Base URL</th><th>Token</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($envs as $e)
                            <tr>
                                <td><strong>{{ $e->name }}</strong></td>
                                <td>{{ $e->base_url }}</td>
                                <td>{{ $e->token ? 'Stored (encrypted)' : '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('environments.destroy', $e->id) }}" data-confirm="This preset will be deleted. Tests already created are not affected." data-confirm-title="Delete preset?" data-confirm-ok="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary" style="padding:6px 12px; font-size:13px; color:var(--error);">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
