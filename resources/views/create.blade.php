@extends('title', 'New Stress Test - RADTEST')

@section('content')
    <h1 class="page-title">New Stress Test</h1>
    <p class="page-subtitle">Atur konfigurasi pengujian sebelum dijalankan.</p>

    <form class="card" style="margin-top:24px; max-width:820px;" method+"POST" action="{{ route('tests.store') }}">
        @csrf
        
        <label>
            Test Name
            <input type="text" name=name value="{{ old('name') }}" placeholder="Conoth: Uji Website Kampus">
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </label>

        <label>
            Target URL
            <input type="text" name="target_url" value="{{ old('target_url') }}" placeholder="Contoh: https://example.com">
            <div class="hint">Masukkan URL target yang akan diuji. Pastikan URL valid dan dapat diakses.</div>
            @error('target_url')<div class="error">{{ $message }}</div>@enderror
        </label>

        <div class="form-grid">
            <label>
                HTTP Method
                <select name="method">
                    <option value="GET" @selected(old('method', 'GET') === 'GET')>GET</option>
                    <option value="POST" @selected(old('method', 'POST') === 'POST')>POST</option>
                    <option value="PUT" @selected(old('method', 'PUT') === 'PUT')>PUT</option>
                    <option value="DELETE" @selected(old('method', 'DELETE') === 'DELETE')>DELETE</option>
                </select>
                @error('method')<div class="error">{{ $message }}</div>@enderror
            </label>   

            <label>
                Virtual Users
                <input type="number" name="virtual_users" value="{{ old('virtual_users', 10) }}" min="1" max="1000">
                @error('virtual_users') <div class="error">{{ $message }}</div> @enderror
            </label>

            <label>
                Ramp Up Time (seconds)
                <input type="number" name="ramp_up_time" value="{{ old('ramp_up_time', 10) }}" min="0" max="3600">
                @error('ramp_up_time') <div class="error">{{ $message }}</div> @enderror
            </label>

            <label>
                Duration (detik)
                <input type="number" name="duration_seconds" value="{{ old('duration_seconds', 60) }}" min="1" max="3600">
                @error('duration_seconds') <div class="error">{{ $message }}</div> @enderror
            </label>
        </div>

        <div style="display:flex; gap:12px;">
            <button type="submit" class="btn">Simpan Konfigurasi</button>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
@endsection