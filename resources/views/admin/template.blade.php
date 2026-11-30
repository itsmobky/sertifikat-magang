@extends('layouts.app')
@section('title','Template Sertifikat')
@section('content')
<div class="pagehead"><div><div class="eyebrow">KONFIGURASI TEMPLATE</div><h1>Template Sertifikat</h1><p>Format modern institusional dua halaman: sertifikat utama dan lampiran nilai.</p></div><a class="button" href="{{ route('certificates.create') }}">Buat draft</a></div>
<section class="panel"><div class="panelhead"><h2>Template aktif</h2><span class="status">Modern institusional</span></div><div class="panelbody"><div class="meta-grid"><div class="meta-item"><span>Dokumen</span><b>2 halaman</b></div><div class="meta-item"><span>Halaman 1</span><b>Sertifikat magang</b></div><div class="meta-item"><span>Halaman 2</span><b>Nilai evaluasi</b></div><div class="meta-item"><span>QR code</span><b>Verifikasi publik</b></div><div class="meta-item"><span>Tanda tangan</span><b>Nama dan jabatan saat penerbitan</b></div><div class="meta-item"><span>Nomor</span><b>Konfigurabel</b></div></div></div></section>
<section class="panel"><div class="panelhead"><h2>Identitas instansi</h2></div><div class="panelbody"><p>Pilihan identitas disiapkan agar format dapat diajukan ke pembimbing tanpa mengunci satu redaksi.</p><div class="meta-grid">@foreach($identities as $identity)<div class="meta-item"><span>Opsi {{ $loop->iteration }}</span><b>{{ $identity }}</b></div>@endforeach</div></div></section>
<section class="panel"><div class="panelhead"><h2>Struktur lampiran evaluasi</h2></div><div class="panelbody"><p>Komponen evaluasi, nilai, predikat, nilai akhir, nama evaluator, dan NIP evaluator disimpan pada data sertifikat dan dirender di halaman kedua PDF.</p></div></section>
<section class="panel"><div class="panelhead"><h2>URL dasar verifikasi QR</h2></div><div class="panelbody">
<p>Jangan mencetak atau membagikan PDF final sebelum domain resmi tersedia dan verifikasi diuji. Gunakan HTTPS pada domain resmi; HTTP hanya untuk pengujian lokal. QR bukan TTE tersertifikasi.</p>
<p>Perubahan URL hanya berlaku untuk PDF yang dibuat setelah pengaturan disimpan. QR pada PDF yang sudah diunduh atau dicetak tidak berubah.</p>
@if(!\App\Models\Setting::getValue('verification_base_url'))
<div class="alert info">URL belum diatur. QR tidak ditampilkan; PDF belum siap untuk distribusi final.</div>
@endif
<form method="post" action="{{ route('template.verification') }}">
@csrf
@method('PUT')
<label for="verification_base_url">URL dasar aplikasi publik (tanpa /verifikasi/t)</label>
<input id="verification_base_url" name="verification_base_url" type="url" maxlength="200" value="{{ old('verification_base_url', \App\Models\Setting::getValue('verification_base_url')) }}">
<button class="primary">Simpan URL verifikasi</button>
</form></div></section>
@endsection