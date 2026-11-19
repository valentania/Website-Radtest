@extends('layouts.auth')

@section('title', 'Confirm Password - RADTEST')

@section('content')
    <h1>Confirm Password</h1>
    <p style="text-align:center; color:var(--text-muted); font-size:13px; margin:-10px 0 22px;">
        This is a secure area. Enter your password to continue.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="field">
            <input type="password" name="password" placeholder="Password" required autofocus autocomplete="current-password">
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn-main">Confirm</button>
    </form>
@endsection
