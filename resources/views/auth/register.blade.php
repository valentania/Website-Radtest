@extends('layouts.auth')

@section('title', 'Register - RADTEST')

@section('content')
    <h1>Create Your Account</h1>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="field">
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Name" required autofocus autocomplete="name">
            @error('name') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="username">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="password" name="password" placeholder="Password" required autocomplete="new-password">
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password">
            @error('password_confirmation') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn-main" style="margin-top:8px;">Sign Up</button>
    </form>

    <div class="or">or</div>

    <div class="btn-google" title="Belum tersedia">
        <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45 24.5c0-1.6-.1-2.7-.4-3.9H24v7.4h12c-.2 1.9-1.6 4.7-4.5 6.6l-.1.3 6.5 5 .5.1C42.600 36.200 45 30.900 45 24.500z"/><path fill="#34A853" d="M24 46c5.900 0 10.900-2 14.500-5.300l-6.900-5.400c-1.800 1.300-4.300 2.200-7.600 2.200-5.800 0-10.700-3.900-12.400-9.200l-.3 0-6.700 5.200-.1.2C8.200 41.200 15.500 46 24 46z"/><path fill="#FBBC05" d="M11.600 28.300c-.5-1.300-.7-2.700-.7-4.300s.3-3 .7-4.300l-.1-.3-6.800-5.300-.2.100C3.200 17.100 2.500 20.500 2.500 24s.8 6.900 2.200 9.800l6.900-5.500z"/><path fill="#EA4335" d="M24 10.500c4.100 0 6.900 1.800 8.500 3.300l6.200-6C34.900 4.200 29.900 2 24 2 15.500 2 8.200 6.800 4.700 14.200l6.900 5.500C13.300 14.400 18.200 10.500 24 10.500z"/></svg>
        Google <span class="soon">Soon</span>
    </div>

    <div class="switch">Already have an account? <a href="{{ route('login') }}">Login here</a></div>
@endsection
