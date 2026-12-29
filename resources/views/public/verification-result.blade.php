@extends('layouts.public')

@section('content')
<section class="verify-card" style="max-width:720px;margin:40px auto">
    <div class="eyebrow">HASIL PENCARIAN REFERENSI</div>

    @if(! $certificate)
        <h1>Sertifikat tidak ditemukan</h1>
        <p>Tidak ada sertifikat publik untuk kode <b>{{ $reference }}</b>. Periksa kembali kode pada dokumen.</p>
    @else
        <h1>{{ $certificate->status === 'Dicabut' ? 'Sertifikat dicabut' : 'Referensi sertifikat terdaftar' }}</h1>

        @if($certificate->status === 'Dicabut')
            <div class="alert error">Dokumen tidak berlaku.</div>
        @endif

        <div class="meta-grid">
            @foreach([
                'Nama peserta' => $certificate->participant->name,
                'Institusi' => $certificate->participant->institution,
                'Nomor sertifikat' => $certificate->number ?? 'Belum tersedia',
                'Kode referensi' => $certificate->reference_code,
                'Status' => $certificate->status,
                'Tanggal terbit' => $certificate->issued_at?->translatedFormat('d M Y') ?? 'Belum tersedia',
            ] as $label => $value)
                <div class="meta-item"><span>{{ $label }}</span><b>{{ $value }}</b></div>
            @endforeach

            @if($certificate->status === 'Dicabut')
                <div class="meta-item"><span>Alasan pencabutan</span><b>{{ $certificate->revocation_reason ?? '—' }}</b></div>
            @endif
            </div>

        <div class="alert info">Keaslian dokumen diverifikasi melalui <b>kode referensi</b> pada halaman ini. Tanda tangan elektronik (TTE) resmi <b>belum diterapkan</b> — dokumen ini masih menggunakan tanda tangan spesimen untuk keperluan demo.</div>

        @if($certificate->status === 'Terbit')
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0">
                <a class="button" href="{{ route('verification.pdf', $certificate->reference_code) }}">⬇ Unduh sertifikat (PDF)</a>
                <a class="button secondary" href="{{ route('verification.pdf', $certificate->reference_code) }}?inline=1" target="_blank" rel="noopener">Lihat PDF</a>
            </div>
        @endif
    @endif

    <a class="button" href="{{ route('home') }}">← Periksa kode lain</a>
</section>
@endsection
