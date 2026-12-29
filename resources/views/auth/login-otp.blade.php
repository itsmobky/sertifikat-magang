@extends('layouts.public')

@section('title','Kode OTP')
@section('content')
<section class="login-wrap"><div class="panel login-card" style="padding:32px">
    <div class="eyebrow">LANGKAH 2 DARI 2</div>
    <h1>Masukkan kode OTP</h1>
    <p>Kode 6 digit dikirim ke {{ $email }}. Berlaku 5 menit.</p>
    <form action="{{ route('login.otp.verify') }}" method="post">
        @csrf
        <label class="field"><span>Kode OTP</span><input type="text" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required autofocus></label>
        <button class="primary">Verifikasi →</button>
    </form>
    <form action="{{ route('login.otp.resend') }}" method="post" style="margin-top:14px">
        @csrf
        <button class="muted-btn">Kirim ulang kode</button>
    </form>
    <p class="help">Kirim ulang diizinkan setiap 60 detik.</p>
    <a href="{{ route('login') }}">← Mulai dari awal</a>
</div></section>
@endsection
