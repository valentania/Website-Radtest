@extends('layouts.auth')

@section('title', 'Reset Password - RADTEST')

@section('content')
    <h1>Reset Password</h1>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <input type="email" name="email" value="{{ old('email', $request->email) }}" placeholder="Email" required autofocus autocomplete="username">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="password" name="password" placeholder="New password" required autocomplete="new-password">
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <input type="password" name="password_confirmation" placeholder="Confirm new password" required autocomplete="new-password">
            @error('password_confirmation') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn-main" style="margin-top:8px;">Reset Password</button>
    </form>
@endsection
