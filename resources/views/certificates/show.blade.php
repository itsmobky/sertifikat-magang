@extends('layouts.app')
@section('title','Detail sertifikat')
@section('content')

@if(in_array($certificate->status, ['Draft','Diajukan','Disetujui'], true))
@php $evalItems = \App\Support\Evaluation::normalizeItems($certificate->evaluation_items); @endphp
<div class="alert info"><b>NILAI EVALUASI</b><p>Isi nilai tiap komponen (0–100). Nilai akhir & predikat dihitung otomatis dari rata-rata komponen. Wajib lengkap sebelum penerbitan.</p></div>
<form method="POST" action="{{ route('certificates.evaluation', $certificate) }}" id="evaluation-form">
    @csrf @method('PUT')
    <fieldset style="border:1px solid var(--line,#dfe5ed);border-radius:8px;padding:12px">
        <legend style="font-size:13px;font-weight:600">Komponen penilaian</legend>
        <div id="component-rows">
            @foreach($evalItems as $i => $item)
            <div class="component-row" style="display:flex;gap:8px;margin-bottom:8px;align-items:center">
                <span style="flex:1;font-weight:600">{{ $item['name'] }}</span><input type="hidden" name="items[{{ $i }}][name]" value="{{ $item['name'] }}">
                <input type="number" class="component-score" name="items[{{ $i }}][score]" value="{{ old('items.'.$i.'.score', $item['score'] !== null ? $item['score'] : '') }}" min="0" max="100" step="0.01" placeholder="Nilai" required style="width:110px">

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
                        'Terbit' => $certificate->issued_at?->format('d M Y') ?? 'Belum tersedia',
                        'Dicabut' => $certificate->revoked_at?->format('d M Y') ?? '—',
                        'Alasan pencabutan' => $certificate->revocation_reason ?? '—',
                    ] as $label => $value)
                        <div class="meta-item"><span>{{ $label }}</span><b>{{ $value }}</b></div>
                    @endforeach
                </div>

                @if($certificate->replacement)
                    <p>Sertifikat pengganti: <a href="{{ route('certificates.show', $certificate->replacement) }}">{{ $certificate->replacement->reference_code }}</a></p>
                @endif

                <div class="alert info">Mode demo: tanda tangan canvas hanya berupa gambar, bukan TTE tersertifikasi.</div>

                <div class="actionbar">
                    @if($certificate->status === 'Draft')
                        <a class="button" href="{{ route('certificates.preview', $certificate) }}">Pratinjau draft</a>
                        <form method="POST" action="{{ route('certificates.submit', $certificate) }}" style="display:inline">@csrf
                            <button class="button" type="submit">Ajukan persetujuan</button>
                        </form>
                        <form method="POST" action="{{ route('certificates.destroy', $certificate) }}" style="display:inline" onsubmit="return confirm('Hapus draft ini? Tindakan tidak bisa dibatalkan.')">@csrf @method('DELETE')
                            <button class="button danger" type="submit">Hapus draft</button>
                        </form>
                    @elseif($certificate->status === 'Diajukan')
                        <form method="POST" action="{{ route('certificates.approve', $certificate) }}" style="display:inline">@csrf
                            <button class="button" type="submit">Setujui pengajuan</button>
                        </form>
                    @elseif($certificate->status === 'Disetujui')
                        <form method="POST" action="{{ route('certificates.issue', $certificate) }}" id="issue-form">@csrf
                            <div class="issue-signer-grid">
                                <div class="field"><label for="issue-signatory-name">Nama penandatangan</label><input id="issue-signatory-name" name="signatory_name" maxlength="150" value="{{ old('signatory_name') }}" required></div>
                                <div class="field"><label for="issue-signatory-title">Jabatan penandatangan</label><input id="issue-signatory-title" name="signatory_title" maxlength="150" value="{{ old('signatory_title') }}" required></div>
                            </div>
                            <div style="margin:12px 0">
                                <span style="font-size:12px;font-weight:600">Tanda tangan (gambar di bawah)</span>
                                <div style="border:1px dashed #94a3b8;border-radius:8px;background:#fff;margin-top:6px">
                                    <canvas id="sig-pad" width="480" height="150" style="width:100%;max-width:480px;height:150px;touch-action:none;cursor:crosshair"></canvas>
                                </div>
                                <input type="hidden" name="signature_data" id="signature_data">
                                <div style="margin-top:6px;display:flex;gap:8px">
                                    <button type="button" class="button secondary" id="sig-clear">Bersihkan</button>
                                </div>
                                <small style="color:#64748b">Canvas opsional. Jika dikosongkan, PDF tidak menampilkan gambar tanda tangan. Ini demo, bukan TTE tersertifikasi.</small>
                            </div>
                            <button class="button" type="submit">Terbitkan &amp; unduh PDF</button>
                        </form>
                    @elseif($certificate->status === 'Terbit')
                        @php
                            $publicUrl = rtrim(config('app.url'), '/').'/verifikasi/t/'.$certificate->access_token;
                            $waText = rawurlencode("Sertifikat magang a.n. {$certificate->participant_name} sudah terbit.\nNomor: {$certificate->number}\nVerifikasi dokumen di tautan berikut: {$publicUrl}");
                        @endphp
                        <a class="button" href="{{ route('certificates.pdf', $certificate) }}">Unduh PDF final</a>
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
                    <p><b>{{ $log->action }}</b> · {{ $log->created_at->format('d M Y H:i') }}<br><small>{{ $log->detail }}</small></p>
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
        const rows = document.getElementById('component-rows');
        const pred = s => s >= 85 ? 'Baik Sekali' : s >= 70 ? 'Baik' : s >= 55 ? 'Cukup' : 'Kurang';
        const recalc = () => {
            const vals = [...form.querySelectorAll('.component-score')]
                .map(i => parseFloat(i.value))
                .filter(v => !isNaN(v));
            const finalEl = document.getElementById('calc-final');
            const predEl = document.getElementById('calc-pred');
            if (vals.length === 0) {
                finalEl.textContent = '—';
                predEl.textContent = '—';
                return;
            }
            const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
            finalEl.textContent = avg.toFixed(2);
            predEl.textContent = pred(avg);
        };
        form.addEventListener('input', recalc);
        form.addEventListener('click', e => {
            if (e.target.classList.contains('remove-row')) {
                const all = rows.querySelectorAll('.component-row');
                if (all.length > 1) e.target.closest('.component-row').remove();
                recalc();
            }
        });
        document.getElementById('add-row')?.addEventListener('click', () => {
            const i = rows.querySelectorAll('.component-row').length;
            const div = document.createElement('div');
            div.className = 'component-row';
            div.style.cssText = 'display:flex;gap:8px;margin-bottom:8px;align-items:center';
            div.innerHTML = '<input type="text" name="items[' + i + '][name]" placeholder="Nama komponen" required style="flex:1">' +
                '<input type="number" class="component-score" name="items[' + i + '][score]" min="0" max="100" step="0.01" placeholder="Nilai" required style="width:110px">' +
                '<button type="button" class="button small remove-row" title="Hapus komponen" style="padding:4px 10px">✕</button>';
            rows.appendChild(div);
        });
        recalc();
    }

    const canvas = document.getElementById('sig-pad');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.strokeStyle = '#182b42';
    let drawing = false, drawn = false;
    const pos = e => {
        const r = canvas.getBoundingClientRect();
        const p = e.touches ? e.touches[0] : e;
        return { x: (p.clientX - r.left) * (canvas.width / r.width), y: (p.clientY - r.top) * (canvas.height / r.height) };
    };
    const start = e => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); e.preventDefault(); };
    const move = e => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); drawn = true; e.preventDefault(); };
    const end = () => { drawing = false; };
    canvas.addEventListener('mousedown', start); canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);
    document.getElementById('sig-clear').addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height); drawn = false;
    });
    document.getElementById('issue-form').addEventListener('submit', () => {
        document.getElementById('signature_data').value = drawn ? canvas.toDataURL('image/png') : '';
    });
})();
</script>
@endpush