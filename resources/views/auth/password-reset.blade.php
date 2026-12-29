@extends('layouts.public')

@section('title','Atur ulang kata sandi')
@section('content')
<section class="login-wrap"><div class="panel login-card" style="padding:32px">
    <div class="eyebrow">RESET KATA SANDI</div>
    <h1>Atur ulang kata sandi</h1>
    <p>Masukkan kode OTP yang dikirim ke {{ $email }} dan kata sandi baru (minimal 12 karakter).</p>
    <form action="{{ route('password.otp.reset') }}" method="post">
        @csrf
        <label class="field"><span>Kode OTP</span><input type="text" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required autofocus></label>
        <label class="field"><span>Kata sandi baru</span><input type="password" name="password" autocomplete="new-password" required></label>
        <label class="field"><span>Konfirmasi kata sandi baru</span><input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button class="primary">Simpan kata sandi →</button>
    </form>
    <p><a href="{{ route('password.otp.request') }}">← Minta kode baru</a></p>
</div></section>
@endsection
