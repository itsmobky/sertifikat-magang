@php
use App\Support\QrPng;


$issued=$certificate->status==='Terbit'; $verifyUrl=route('verification.show',$certificate->reference_code); $qr=$issued?QrPng::base64($verifyUrl,6):null;
$items=\App\Support\Evaluation::normalizeItems($certificate->evaluation_items);
$pred=\App\Support\Evaluation::predicate(...);
$fmt=function($d){return $d?$d->locale('id')->translatedFormat('d F Y'):'-';};
$period=trim(($certificate->participant_start_date?$certificate->participant_start_date->locale('id')->translatedFormat('j F Y'):'-').' s.d. '.($certificate->participant_end_date?$certificate->participant_end_date->locale('id')->translatedFormat('j F Y'):'-'));
$signatory = [
    'name' => $certificate->signatory_name,
    'title' => $certificate->signatory_title,
    'nip' => $certificate->signatory_nip,
];

$signatureImage = $issued && $certificate->signature_image && \Illuminate\Support\Facades\Storage::disk('local')->exists($certificate->signature_image)
    ? 'data:image/png;base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($certificate->signature_image)) : null;

// FIX: Embed template as base64 to bypass Dompdf URL issues
$bg1 = file_exists(public_path('assets/certificates/blanko-1.png')) 
    ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('assets/certificates/blanko-1.png')))
    : '';
$bg2 = file_exists(public_path('assets/certificates/blanko-2.png')) 
    ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('assets/certificates/blanko-2.png')))
    : '';
@endphp
<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
@page{size:A4 landscape;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}
body{font-family:Helvetica,Arial,sans-serif;color:#1a1a1a}
.sheet{width:297mm;height:210mm;page-break-after:always;position:relative}
.sheet{overflow:hidden}
.sheet:last-child{page-break-after:auto}
.template-bg{position:absolute;left:0;top:0;width:100%;height:100%;z-index:0}
.content{position:absolute;inset:0;z-index:1}
.center{text-align:center}
.title,.given{display:none}
.name{position:absolute;top:45.5%;left:15%;right:15%;text-align:center;font-size:25pt;font-style:italic;font-weight:bold;padding-bottom:1.5mm}
.desc{position:absolute;top:53.5%;left:19%;right:19%;text-align:center;font-size:10.5pt;line-height:1.35}
.period{display:none}
.sign{position:absolute;right:12%;top:73%;width:24%;text-align:center;font-size:10.5pt}
.sign .role{margin-bottom:16mm}
.sign .img img{max-height:14mm}
.sign .nm{font-weight:bold;text-decoration:underline}
/* halaman 2 */
.h2title{position:absolute;top:8%;left:18%;right:12%;text-align:center;font-size:15pt;font-weight:bold;color:#2D4EA2}
.h2sub{position:absolute;top:13%;left:18%;right:12%;text-align:center;font-size:9.5pt;color:#444}
table.nilai{position:absolute;top:18%;left:18%;right:12%;width:70%;border-collapse:collapse;font-size:10.5pt}
table.nilai th,table.nilai td{border:1px solid #9aa7b8;padding:2.2mm 3mm;text-align:left}
table.nilai th{background:rgba(45,78,162,.08);color:#1c3f8f;font-size:9.5pt;letter-spacing:.5px;text-transform:uppercase}
table.nilai td.num,table.nilai th.num{text-align:center;width:10mm}
table.nilai tr.total td{font-weight:bold;background:rgba(45,78,162,.05)}
.h2sign{position:absolute;right:10%;top:74%;width:26%;text-align:center;font-size:10.5pt}
.h2sign .img img{max-height:14mm}
.h2sign .nm{font-weight:bold;text-decoration:underline}
.footer{position:absolute;left:18%;bottom:4.5%;font-size:8.5pt;color:#555}
</style></head><body>

{{-- ================= HALAMAN 1 ================= --}}
<section class="sheet"><img class="template-bg" src="{{ $bg1 }}"><div class="content">
<div class="title">SERTIFIKAT MAGANG</div>
<div class="given">DENGAN INI MENYATAKAN BAHWA:</div>
<div class="name">{{ $certificate->participant_name }}</div>
<div class="desc">
No. Peserta <b>{{ $certificate->participant_student_id }}</b>, Program Studi <b>{{ $certificate->participant_major }}</b> dari <b>{{ $certificate->participant_institution }}</b>
telah melaksanakan kegiatan Magang / Praktik Kerja Lapangan di <b>{{ $certificate->participant_unit }}</b>, Diskominfotik Kota Banjarmasin,
selama periode <b>{{ $period }}</b>.
Kami mengucapkan terima kasih atas kontribusi yang telah diberikan dan berharap pengalaman ini dapat bermanfaat untuk pengembangan karier di masa depan.
</div>
<div class="sign">
<div class="role">Banjarmasin, {{ $fmt($certificate->document_date) }}<br>{{ $signatory['title'] }}</div>
<div class="img">@if($signatureImage)<img src="{{ $signatureImage }}">@endif</div>
<div class="nm">{{ $signatory['name'] }}</div>
<div>@if($signatory['nip'])NIP. {{ $signatory['nip'] }}@endif</div>
</div>
<div class="footer">{{ $issued ? 'DEMO · BUKAN TTE RESMI' : 'DRAFT · BELUM DITERBITKAN' }}</div>
</div></section>

{{-- ================= HALAMAN 2: LAMPIRAN NILAI ================= --}}
<section class="sheet"><img class="template-bg" src="{{ $bg2 }}"><div class="content">
<div class="h2title">LAMPIRAN NILAI EVALUASI MAGANG</div>
<div class="h2sub">Lampiran sertifikat nomor {{ $certificate->number ?: '(akan diisi saat penerbitan)' }} a.n. {{ $certificate->participant_name }}</div>
<table class="nilai">
<thead><tr><th class="num">No</th><th>Komponen Penilaian</th><th class="num">Nilai</th><th>Predikat</th></tr></thead>
<tbody>
<?php foreach($items as $i=>$item): ?>
<tr><td class="num">{{ $i+1 }}</td><td>{{ $item['name'] }}</td><td class="num">{{ $item['score'] ?? '-' }}</td><td><?php echo $pred($item['score']??null); ?></td></tr>
<?php endforeach; ?>
<tr class="total"><td class="num"></td><td>Nilai Akhir (rata-rata)</td><td class="num">{{ $certificate->evaluation_final ?? '-' }}</td><td>{{ $certificate->evaluation_predicate ?? '-' }}</td></tr>
</tbody>
</table>
<div class="h2sign">
<div class="role">Banjarmasin, {{ $fmt($certificate->document_date) }}<br>Evaluator / Pembimbing Lapangan</div>
<div class="nm">{{ $certificate->evaluation_supervisor ?? '-' }}</div>
<div>@if($certificate->evaluation_supervisor_nip)NIP. {{ $certificate->evaluation_supervisor_nip }}@endif</div>
</div>
<div class="footer">{{ $certificate->reference_code }} · Lampiran Penilaian · Verifikasi: {{ rtrim(config('app.url'),'/') }}/verifikasi/t/{{ $certificate->access_token }}</div>
</div></section>
</body></html>
