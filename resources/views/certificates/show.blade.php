@extends('layouts.app')
@section('title','Detail sertifikat')
@section('content')

@if(in_array($certificate->status, ['Draft','Diajukan','Disetujui'], true))
@php $evalItems = \App\Support\Evaluation::normalizeItems(($certificate->content_version ?? 1) >= 2 ? $certificate->evaluation_items : null); @endphp
<div class="alert info"><b>NILAI EVALUASI</b><p>Isi nilai tiap komponen (0–100). Nilai akhir & predikat dihitung otomatis dari rata-rata kedua kelompok (Prestasi dan Etos Kerja). Wajib lengkap sebelum penerbitan.</p></div>
<form method="POST" action="{{ route('certificates.evaluation', $certificate) }}" id="evaluation-form">
    @csrf @method('PUT')
    <fieldset style="border:1px solid var(--line,#dfe5ed);border-radius:8px;padding:12px">
        <legend style="font-size:13px;font-weight:600">Komponen penilaian</legend>
        <p id="group-averages"></p><div id="component-rows">
            @foreach($evalItems as $i => $item)
                            @if($i === 0 || $evalItems[$i-1]['group'] !== $item['group'])<h3>{{ \App\Support\Evaluation::GROUPS[$item['group']] }}</h3>@endif
            <div class="component-row" style="display:flex;gap:8px;margin-bottom:8px;align-items:center">
                <span style="flex:1;font-weight:600">{{ $item['name'] }}</span><input type="hidden" name="items[{{ $i }}][name]" value="{{ $item['name'] }}">
                <input type="number" class="component-score" data-group="{{ $item['group'] }}" name="items[{{ $i }}][score]" value="{{ old('items.'.$i.'.score', $item['score'] !== null ? $item['score'] : '') }}" min="0" max="100" step="0.01" placeholder="Nilai" required style="width:110px"><output class="row-predicate"></output>

            </div>
            @endforeach
        </div>
        
        <div style="margin-top:12px;padding:10px;background:var(--soft,#eef3fb);border-radius:6px;display:flex;gap:24px;flex-wrap:wrap">
            <div><small>Nilai akhir (rata-rata)</small><br><strong id="calc-final" style="font-size:18px">{{ $certificate->evaluation_final !== null ? number_format((float) $certificate->evaluation_final, 2) : '—' }}</strong></div>
            <div><small>Predikat</small><br><strong id="calc-pred" style="font-size:18px">{{ $certificate->evaluation_predicate ?? '—' }}</strong></div>
        </div>
        <label style="margin-top:12px">Nama evaluator <input name="evaluation_supervisor" maxlength="150" value="{{ old('evaluation_supervisor', $certificate->evaluation_supervisor) }}" required></label>
        <label>NIP evaluator (opsional) <input name="evaluation_supervisor_nip" maxlength="100" value="{{ old('evaluation_supervisor_nip', $certificate->evaluation_supervisor_nip) }}"></label>
    </fieldset>
    <button class="button" type="submit">Simpan nilai evaluasi</button>
</form>
@endif

@if($certificate->status === 'Draft')
<div class="alert info"><b>DOKUMEN DRAFT</b><p>Bukan sertifikat final; tanpa nomor resmi dan tanpa klaim masa berlaku.</p></div>
<form method="POST" action="{{ route('certificates.update', $certificate) }}">
    @csrf @method('PUT')
    <label>Tanggal dokumen <input type="date" name="document_date" value="{{ old('document_date', $certificate->document_date?->format('Y-m-d')) }}" required></label>
    
    
    <button type="submit" class="button primary" style="margin-top:16px;padding:12px 20px;border-radius:10px;font-weight:600">Simpan perubahan draft</button>
</form>
@endif

<div class="pagehead">
    <div>
        <div class="eyebrow">DETAIL SERTIFIKAT</div>
        <h1>{{ $certificate->number ?? 'Belum diterbitkan' }}</h1>
        <p>{{ $certificate->participant->name }} · {{ $certificate->reference_code }}</p>
    </div>
    <a class="button" href="{{ route('certificates.index') }}">← Kembali</a>
</div>

<div class="columns">
    <div>
        <section class="panel">
            <div class="panelhead"><h2>Status penerbitan</h2></div>
            <div class="panelbody">
                <div class="statusbar"><b>{{ $certificate->status }}</b><span>{{ $certificate->status === 'Dicabut' ? 'Dokumen tidak berlaku' : 'Status pencatatan database' }}</span></div>
                <div class="meta-grid">
                    @foreach([
                        'Peserta' => $certificate->participant->name,
                        'Nomor' => $certificate->number ?? 'Belum tersedia',
                        'Referensi' => $certificate->reference_code,
                        'Terbit' => $certificate->issued_at?->translatedFormat('d M Y') ?? 'Belum tersedia',
                        'Dicabut' => $certificate->revoked_at?->translatedFormat('d M Y') ?? '—',
                        'Alasan pencabutan' => $certificate->revocation_reason ?? '—',
                    ] as $label => $value)
                        <div class="meta-item"><span>{{ $label }}</span><b>{{ $value }}</b></div>
                    @endforeach
                </div>

                @if($certificate->replacement)
                    <p>Sertifikat pengganti: <a href="{{ route('certificates.show', $certificate->replacement) }}">{{ $certificate->replacement->reference_code }}</a></p>
                @endif

                <div class="alert info">Dokumen ini belum menggunakan TTE tersertifikasi. Nama, jabatan, dan NIP merupakan metadata pejabat; area barcode disediakan kosong untuk pengembangan berikutnya.</div>

                <div class="actionbar">
                    @if($certificate->status === 'Draft')
                        <a class="button" href="{{ route('certificates.preview', $certificate) }}">Pratinjau draft</a>
                        <form method="POST" action="{{ route('certificates.submit', $certificate) }}" style="display:inline">@csrf
                            <button class="button" type="submit">Ajukan persetujuan</button>
                        </form>
@if(auth()->user()->role === 'Admin')
                        <form method="POST" action="{{ route('certificates.destroy', $certificate) }}" style="display:inline" onsubmit="return confirm('Hapus draft ini? Tindakan tidak bisa dibatalkan.')">@csrf @method('DELETE')
                            <button class="button danger" type="submit">Hapus draft</button>
                        </form>
@endif
                    @elseif($certificate->status === 'Diajukan')
@if(auth()->user()->role === 'Admin')
                        <form method="POST" action="{{ route('certificates.approve', $certificate) }}" style="display:inline">@csrf
                            <button class="button" type="submit">Setujui pengajuan</button>
                        </form>
@endif
                    @elseif($certificate->status === 'Disetujui')
@if(auth()->user()->role === 'Admin')
                        <form method="POST" action="{{ route('certificates.issue', $certificate) }}" id="issue-form">@csrf
                            <div class="issue-signer-grid">
<div class="field"><label>Nomor sertifikat resmi</label><input name="number" maxlength="150" value="{{ old('number') }}" required></div>
<div class="field"><label>NIP penandatangan (opsional)</label><input name="signatory_nip" maxlength="100" value="{{ old('signatory_nip') }}"></div>
                                <div class="field"><label for="issue-signatory-name">Nama penandatangan</label><input id="issue-signatory-name" name="signatory_name" maxlength="150" value="{{ old('signatory_name') }}" required></div>
                                <div class="field"><label for="issue-signatory-title">Jabatan penandatangan</label><input id="issue-signatory-title" name="signatory_title" maxlength="150" value="{{ old('signatory_title') }}" required></div>
                            </div>
                            <button class="button" type="submit">Terbitkan &amp; unduh PDF</button>
                        </form>
@endif
                    @elseif($certificate->status === 'Terbit')
                        @php
                            $publicUrl = rtrim(\App\Models\Setting::getValue('verification_base_url') ?: config('app.url'), '/').'/verifikasi/t/'.$certificate->access_token;
                            $waText = rawurlencode("Sertifikat magang a.n. {$certificate->participant_name} sudah terbit.\nNomor: {$certificate->number}\nVerifikasi dokumen di tautan berikut: {$publicUrl}");
                        @endphp
                        <a class="button" href="{{ route('certificates.pdf', $certificate) }}">Unduh PDF final</a>
@if(auth()->user()->role === 'Admin')
<button class="button danger" type="button" id="revoke-open">Cabut sertifikat</button>
<dialog id="revoke-dialog">
<form method="POST" action="{{ route('certificates.revoke', $certificate) }}">@csrf
<h2 style="margin-top:0">Cabut sertifikat</h2>
<p>Setelah dicabut, dokumen tidak berlaku dan tautan verifikasi publik (termasuk tautan WhatsApp/token) otomatis mati. Tindakan tercatat pada audit.</p>
<label class="field"><span>Alasan pencabutan *</span>
<textarea name="revocation_reason" maxlength="500" required placeholder="Contoh: dokumen diterbitkan dengan data peserta yang salah">{{ old('revocation_reason') }}</textarea>
</label>
<div class="actions" style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px">
<button type="button" id="revoke-cancel">Batal</button>
<button class="danger" type="submit">Cabut sertifikat</button>
</div>
</form>
</dialog>
@endif
                        <a class="button primary" href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener">Bagikan via WhatsApp</a>
                        <a class="button" href="#" id="copy-link" data-url="{{ $publicUrl }}">Salin tautan</a>
                        <a class="button secondary" href="{{ route('verification.show', $certificate->reference_code) }}" target="_blank" rel="noopener">Halaman verifikasi publik</a>
                    @endif
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panelhead"><h2>Riwayat audit</h2></div>
            <div class="panelbody">
                @forelse($history as $log)
                    <p><b>{{ $log->action }}</b> · {{ $log->created_at->translatedFormat('d M Y H:i') }}<br><small>{{ $log->detail }}</small></p>
                @empty
                    <p>Belum ada riwayat.</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="panel">
        <div class="panelhead"><h2>Informasi peserta</h2></div>
        <div class="panelbody">
            <div class="meta-grid">
                <div class="meta-item"><span>Nama</span><b>{{ $certificate->participant_name }}</b></div>
                <div class="meta-item"><span>NIM</span><b>{{ $certificate->participant_student_id }}</b></div>
                <div class="meta-item"><span>Institusi</span><b>{{ $certificate->participant_institution }}</b></div>
                <div class="meta-item"><span>Jurusan</span><b>{{ $certificate->participant_major }}</b></div>
                <div class="meta-item"><span>Unit</span><b>{{ $certificate->participant_unit }}</b></div>
            </div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const copyBtn = document.getElementById('copy-link');
    if (copyBtn) {
        copyBtn.addEventListener('click', e => {
            e.preventDefault();
            const url = copyBtn.dataset.url;
            const done = () => { copyBtn.textContent = 'Tautan disalin ✓'; setTimeout(() => copyBtn.textContent = 'Salin tautan', 2500); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(done);
            } else {
                const ta = document.createElement('textarea');
                ta.value = url; document.body.appendChild(ta); ta.select();
                document.execCommand('copy'); ta.remove(); done();
            }
        });
    }

    const form = document.getElementById('evaluation-form');
    if (form) {
        const pred = s => s < 30 ? 'Kurang Sekali' : s < 51 ? 'Kurang' : s < 65 ? 'Cukup' : s < 80 ? 'Baik' : 'Baik Sekali';
        const recalc = () => {
            const inputs = [...form.querySelectorAll('.component-score')];
            inputs.forEach(i => i.parentElement.querySelector('.row-predicate').textContent = i.value === '' ? '—' : pred(Number(i.value)));
            const groups = ['prestasi', 'etos'].map(g => {
                const rows = inputs.filter(i => i.dataset.group === g);
                return rows.length && rows.every(i => i.value !== '' && i.validity.valid) ? Math.round((rows.reduce((s,i)=>s+Number(i.value),0)/rows.length + Number.EPSILON)*100)/100 : null;
            });
            document.getElementById('group-averages').textContent = groups.map((v,i)=>(i ? 'Etos Kerja: ' : 'Prestasi: ')+(v === null ? '—' : v.toFixed(2)+' / '+pred(v))).join(' · ');
            const avg = groups.includes(null) ? null : Math.round(((groups[0]+groups[1])/2+Number.EPSILON)*100)/100;
            document.getElementById('calc-final').textContent = avg === null ? '—' : avg.toFixed(2);
            document.getElementById('calc-pred').textContent = avg === null ? '—' : pred(avg);
        };
        form.addEventListener('input', recalc);
        recalc();
    }

    const revokeOpen = document.getElementById('revoke-open');
    const revokeDialog = document.getElementById('revoke-dialog');
    if (revokeOpen && revokeDialog) {
        revokeOpen.addEventListener('click', () => revokeDialog.showModal());
        const cancel = document.getElementById('revoke-cancel');
        if (cancel) cancel.addEventListener('click', () => revokeDialog.close());
    }

})();
</script>
@endpush