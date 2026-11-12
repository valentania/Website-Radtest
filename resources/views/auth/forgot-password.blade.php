@extends('layouts.auth')

@section('title', 'Forgot Password - RADTEST')

@section('content')
    <h1>Forgot Password</h1>
    <p style="text-align:center; color:var(--text-muted); font-size:13px; margin:-10px 0 22px;">
        Masukkan email akunmu. Kami akan mengirim link untuk membuat password baru.
    </p>

    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="field">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus autocomplete="username">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn-main">Send Reset Link</button>
    </form>

    <div class="switch">Ingat password? <a href="{{ route('login') }}">Back to login</a></div>
@endsection
