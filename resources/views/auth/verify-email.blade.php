@extends('layouts.auth')

@section('title', 'Verify Email - RADTEST')

@section('content')
    <h1>Verify Your Email</h1>
    <p style="text-align:center; color:var(--text-muted); font-size:13px; margin:-10px 0 22px;">
        Kami sudah mengirim link verifikasi ke emailmu. Belum menerima? Kirim ulang di bawah.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="status">Link verifikasi baru sudah dikirim.</div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn-main">Resend Verification Email</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" style="margin-top:14px; text-align:center;">
        @csrf
        <button type="submit" style="background:none; border:0; color:var(--primary); font:inherit; font-size:13px; cursor:pointer;">Logout</button>
    </form>
@endsection
