@extends('layouts.app')
@section('title','Buat draft')
@section('content')
<div class="pagehead"><div><div class="eyebrow">DRAFT SERTIFIKAT</div><h1>Buat draft</h1><p>Lengkapi data rancangan. Dokumen belum diterbitkan atau ditandatangani.</p></div><a class="button" href="{{ route('certificates.index') }}">Kembali</a></div>
<section class="panel"><div class="panelbody">
<form method="POST" action="{{ route('certificates.store') }}">@csrf
<label class="field"><span>Peserta aktif</span><select name="participant_id" id="draft-participant" required><option value="">Pilih peserta</option>@foreach($participants as $p)<option value="{{ $p->id }}" @selected(old('participant_id')==$p->id) data-summary="{{ $p->student_id }} · {{ $p->institution }} · {{ $p->major }} · {{ $p->unit }} · {{ $p->start_date?->translatedFormat('d M Y') }} – {{ $p->end_date?->translatedFormat('d M Y') }}">{{ $p->name }}</option>@endforeach</select></label>
<div class="alert info" id="draft-summary">Data peserta akan disalin otomatis saat disimpan.</div>
<label class="field"><span>Tanggal dokumen</span><input type="date" name="document_date" value="{{ old('document_date') }}" required></label>

<button type="submit" class="primary">Simpan Draft Demo</button></form></div></section>
<script>const pick=document.getElementById('draft-participant');function summary(){document.getElementById('draft-summary').textContent=pick.selectedOptions[0]?.dataset.summary||'Data peserta akan disalin otomatis saat disimpan.';}pick.addEventListener('change',summary);summary();</script>
@endsection
