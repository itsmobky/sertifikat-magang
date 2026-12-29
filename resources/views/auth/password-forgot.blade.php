@extends('layouts.public')

@section('title','Lupa kata sandi')
@section('content')
<section class="login-wrap"><div class="panel login-card" style="padding:32px">
    <div class="eyebrow">RESET KATA SANDI</div>
    <h1>Lupa kata sandi</h1>
    <p>Masukkan email akun Admin/Petugas. Kode OTP 6 digit akan dikirim bila email terdaftar.</p>
    <form action="{{ route('password.otp.email') }}" method="post">
        @csrf
        <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <button class="primary">Kirim kode OTP →</button>
    </form>
    <p><a href="{{ route('login') }}">← Kembali ke login</a></p>
</div></section>
@endsection
