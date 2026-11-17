@extends('layouts.auth')

@section('title', 'Login - RADTEST')

@section('content')
    <h1>Welcome Back</h1>

    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="field">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus autocomplete="username">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="row">
            <label><input type="checkbox" name="remember"> Remember me</label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <button type="submit" class="btn-main">Login</button>
    </form>


    @if (Route::has('register'))
        <div class="switch">Don't have an account? <a href="{{ route('register') }}">Sign up</a></div>
    @endif
@endsection
