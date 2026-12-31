@php
/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/
$issued = $certificate->status === 'Terbit';
$verificationBase = \App\Models\Setting::getValue('verification_base_url');
$verificationUrl = $issued && $verificationBase && $certificate->access_token ? rtrim($verificationBase, '/').'/verifikasi/t/'.$certificate->access_token : null;
$qrPng = $verificationUrl ? \App\Support\QrPng::base64($verificationUrl) : null;
$official = ($certificate->content_version ?? 1) >= 2;
$items  = \App\Support\Evaluation::normalizeItems($certificate->evaluation_items);
$pred = $official ? \App\Support\Evaluation::predicate(...) : \App\Support\Evaluation::legacyPredicate(...);

$fmt = function ($d) {
    return $d ? $d->locale('id')->translatedFormat('d F Y') : '-';
};

$fmtShort = function ($d) {
    return $d ? $d->locale('id')->translatedFormat('j F Y') : '-';
};

$period = $fmtShort($certificate->participant_start_date).' s.d. '.$fmtShort($certificate->participant_end_date);

$signatory = [
    'name'  => $certificate->signatory_name,
    'title' => $certificate->signatory_title,
    'nip'   => $certificate->signatory_nip,
];

/*
|--------------------------------------------------------------------------
| GAMBAR LATAR (di-embed base64 agar lolos dari masalah URL Dompdf)
|--------------------------------------------------------------------------
*/
$embedImage = function (string $path) {
    return is_file($path) ? 'data:image/png;base64,'.base64_encode(file_get_contents($path)) : '';
};
$bg1 = $embedImage(public_path('assets/certificates/blanko-1.png'));
$bg2 = $embedImage(public_path('assets/certificates/blanko-2.png'));

@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
/* ===== Dasar halaman ===== */
@page{size:A4 landscape;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:Helvetica,sans-serif;color:#1f2937}
.sheet{width:297mm;height:210mm;position:relative;overflow:hidden;page-break-after:always}
.sheet:last-child{page-break-after:auto}
.template-bg{position:absolute;left:0;top:0;width:100%;height:100%;z-index:0}
.content{position:absolute;inset:0;z-index:1}

/* Garis biru pada latar halaman 1 berada di 383pt; teks harus selesai di atasnya. */

/* ===== Halaman 1: sertifikat ===== */
.official-number{position:absolute;top:35.8%;left:20%;right:20%;text-align:center;font-size:12.5pt}
.declaration{position:absolute;top:40%;left:20%;right:20%;text-align:center;font-size:12.5pt;line-height:1.3}
.official-number{position:absolute;top:219pt;left:0;width:842pt;text-align:center;font-size:10pt;line-height:1}
.declaration{position:absolute;top:238pt;left:172pt;width:497pt;text-align:center;font-size:9pt;line-height:1}
.identity-rows{margin-left:4.4776%;width:95.5224%;border-collapse:collapse;font-size: 19px;position:absolute;top:254pt;left:196pt;line-height:1.35}
.identity-rows td{padding:0;vertical-align:top}
.identity-rows td:last-child{font-weight:bold}
.identity-rows .label{width:125pt}
.identity-rows .separator{width:12pt}
.desc{position:absolute;top:339pt;left:172pt;width:497pt;text-align:center;font-size:10pt;line-height:1.45}
.desc b{font-weight:bold;color:#0f172a}
/* Jaga titik penutup kalimat menempel pada predikat agar tidak pernah yatim di baris baru. */
.predicate{white-space:nowrap}
.participant-content{position:absolute;top:43%;left:20%;width:72%}
.participant-content .identity-rows{position:static;margin:0;width:100%}
.identity-rows .label{width:24%}
.desc{margin-top:1mm;position:static;width:100%;font-size:17px}
/* approved completion typography: font-size: 17px */
.sign-role,.sign-name{position:absolute;left:520pt;width:260pt;text-align:center;font-size:10pt;line-height:1.3}
.sign-role{top:397pt}
/* Ruang QR menggantikan tanda tangan: kosong saat URL verifikasi belum diisi,
   terisi QR 75pt (ukuran resmi) saat aktif — di antara jabatan dan nama seperti contoh resmi. */
.barcode-reserved{height:92pt;text-align:center}
.barcode-reserved img{width:75pt;height:75pt;margin-top:8pt}
.sign-name{top:537pt}
.sign-name .nm{font-weight:bold;text-decoration:underline;color:#0f172a;white-space:nowrap}

/* ===== Halaman 2: lampiran nilai ===== */
.back-flow{position:absolute;top:11%;left:126pt;width:590pt}
.h2title{text-align:center;font-size:28pt;line-height:1;font-weight:bold;letter-spacing:.5px;color:#075B9F}
.h2sub{text-align:center;font-size:12pt;line-height:1.2;color:#444;margin-bottom:3mm}
.back-identity{width:100%;border-collapse:collapse;font-size:12pt;line-height:1;margin-bottom:3mm}
.back-identity td{padding:0;vertical-align:top}
.back-identity td:last-child{font-weight:bold}
.back-identity .label{width:115pt}.back-identity .separator{width:10pt}
table.nilai{width:100%;border-collapse:collapse;font-size:12.5pt;line-height:1}
table.nilai th,table.nilai td{border:1px solid #9aa7b8;padding:2.4mm 3mm;text-align:left}
table.nilai th{background:rgba(7,91,159,.10);color:#075B9F;font-size:11pt;letter-spacing:.5px;text-transform:uppercase}
table.nilai td.num,table.nilai th.num{text-align:center;width:12mm}
table.nilai tr.total td{font-weight:bold;background:rgba(7,91,159,.06)}
.score-columns{width:100%;border-collapse:collapse}.score-columns>tbody>tr>td{width:49%;vertical-align:top;padding:0}.score-columns>tbody>tr>td.score-gap{width:2%}
.official-group,.official-indicators{width:100%;border-collapse:collapse;font-size:9pt;line-height:1}
.official-group th,.official-group td,.official-indicators th,.official-indicators td{border:1px solid #9aa7b8;padding:1mm 1.5mm}
.official-group th,.official-indicators th{background:#075B9F;color:#ffffff}
.official-group td:first-child,.official-group td:nth-child(3),.official-indicators td:first-child{text-align:center}
.official-final{margin:2.5mm 0;text-align:left;font-size:10pt;line-height:1.3}
.official-final .tag{background:#075B9F;color:#ffffff;font-weight:bold;padding:1pt 8pt}
.official-final .note{font-size:8pt;font-style:italic}
.official-indicators{font-size:8pt}
.contacts{position:absolute;top:79%;left:22%;width:42%;font-family:DejaVu Sans,sans-serif;font-size:7.5pt;line-height:1.1}
.contacts table{width:100%;border-collapse:collapse}
.contacts td{vertical-align:top;padding:0 0 1.5mm}
.contacts .icon{width:5mm;padding-right:1.5mm}
.contacts img{width:3.5mm;height:3.5mm}
/* Halaman 2 saja: kontak di pojok kiri bawah, tidak menumpuk tabel rubrik. */
.contacts-page2{top:auto;bottom:3%;left:4%}
</style>
</head>
<body>

{{-- ================= HALAMAN 1: SERTIFIKAT ================= --}}
<section class="sheet">
    <img class="template-bg" src="{{ $bg1 }}">
    <div class="content">

        @if($official)<!-- Identitas instansi sudah tercetak pada latar asli; jangan ditimpa. --><div class="official-number">Nomor: {{ $certificate->number ?: '(diisi manual saat penerbitan)' }}</div>@endif
        <div class="declaration">Kepala Dinas Komunikasi, Informatika dan Statistik Kota Banjarmasin. Dengan ini menerangkan bahwa</div>
        <div class="participant-content">
        <table class="identity-rows">
            <tr><td class="label">Nama</td><td class="separator">:</td><td><b>{{ $certificate->participant_name }}</b></td></tr>
            <tr><td class="label">NIS/NIM/NPM</td><td class="separator">:</td><td>{{ $certificate->participant_student_id }}</td></tr>
            <tr><td class="label">Tempat/Tgl. Lahir</td><td class="separator">:</td><td>{{ $certificate->participant_birth_place ?: '-' }}, {{ $fmtShort($certificate->participant_birth_date) }}</td></tr>
            <tr><td class="label">Sekolah/Universitas</td><td class="separator">:</td><td>{{ $certificate->participant_institution }}</td></tr>
            <tr><td class="label">Jurusan/Prodi</td><td class="separator">:</td><td>{{ $certificate->participant_major }}</td></tr>
        </table>
        <div class="desc">
            Telah mengikuti dan menyelesaikan Praktik Kerja Lapangan (PKL)/Magang pada <b>{{ $certificate->participant_unit }}</b>,
            periode <b>{{ $period }}</b> dengan hasil <span class="predicate"><b>{{ $certificate->evaluation_predicate ?? '-' }}.</b></span>
        </div>
        </div>
        <div class="contacts"><table>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-location.png')) }}" alt="contact-location.png"></td><td>Jalan RE. Martadinata No. 1 Gedung B Lantai Dasar Banjarmasin Kode Pos 70111</td></tr>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-globe.png')) }}" alt="contact-globe.png"></td><td>diskominfotik.banjarmasinkota.go.id</td></tr>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-envelope.png')) }}" alt="contact-envelope.png"></td><td>diskominfotik@banjarmasin.go.id</td></tr>
        </table></div>

        <div class="sign-role">
            <div class="sign-title">Banjarmasin, {{ $fmt($certificate->document_date) }}<br>{{ $signatory['title'] }}</div>
            <div class="barcode-reserved">@if($qrPng)<img class="qr" src="{{ $qrPng }}" alt="QR verifikasi">@endif</div>
        </div>
        <div class="sign-name">
            <span class="nm">{{ $signatory['name'] }}</span>
            @if($signatory['nip'])<br>NIP. {{ $signatory['nip'] }}@endif
        </div>

        @unless($issued)<div style="position:absolute;left:35%;bottom:6%;font-size:9.5pt;color:#6b7280">DRAFT · BELUM DITERBITKAN</div>@endunless

    </div>
</section>

{{-- ================= HALAMAN 2: LAMPIRAN NILAI ================= --}}
<section class="sheet">
    <img class="template-bg" src="{{ $bg2 }}">
    <div class="content">

        <div class="back-flow">
        <div class="h2title">DAFTAR NILAI</div>
        <div class="h2sub">PRAKTIK KERJA LAPANGAN (PKL)/MAGANG</div>
        <table class="back-identity">
            <tr><td class="label">Nama</td><td class="separator">:</td><td><b>{{ $certificate->participant_name }}</b></td></tr>
            <tr><td class="label">NIS/NIM/NPM</td><td class="separator">:</td><td>{{ $certificate->participant_student_id }}</td></tr>
            <tr><td class="label">Sekolah/Universitas</td><td class="separator">:</td><td>{{ $certificate->participant_institution }}</td></tr>
            <tr><td class="label">Jurusan/Prodi</td><td class="separator">:</td><td>{{ $certificate->participant_major }}</td></tr>
            <tr><td class="label">Penempatan</td><td class="separator">:</td><td>{{ $certificate->participant_unit }}</td></tr>
        </table>

        @if($official)
        @include('certificates.official-tables')
        @else
        <table class="nilai">
            <thead>
                <tr>
                    <th class="num">No</th>
                    <th>Komponen Penilaian</th>
                    <th class="num">Nilai</th>
                    <th>Predikat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i => $item)
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td>{{ $item['name'] }}</td>
                    <td class="num">{{ $item['score'] ?? '-' }}</td>
                    <td>{{ $pred($item['score'] ?? null) }}</td>
                </tr>
                @endforeach
                <tr class="total">
                    <td class="num"></td>
                    <td>Nilai Akhir (rata-rata)</td>
                    <td class="num">{{ $certificate->evaluation_final ?? '-' }}</td>
                    <td>{{ $certificate->evaluation_predicate ?? '-' }}</td>
                </tr>
            </tbody>
        </table>

        @endif
        </div>

        <div class="contacts contacts-page2"><table>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-location.png')) }}" alt="contact-location.png"></td><td>Jalan RE. Martadinata No. 1 Gedung B Lantai Dasar Banjarmasin Kode Pos 70111</td></tr>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-globe.png')) }}" alt="contact-globe.png"></td><td>diskominfotik.banjarmasinkota.go.id</td></tr>
            <tr><td class="icon"><img src="{{ $embedImage(public_path('assets/certificates/contact-envelope.png')) }}" alt="contact-envelope.png"></td><td>diskominfotik@banjarmasin.go.id</td></tr>
        </table></div>

    </div>
</section>

</body>
</html>
