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


    <div class="switch">Already have an account? <a href="{{ route('login') }}">Login here</a></div>
@endsection
