@php
/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/
$issued = $certificate->status === 'Terbit';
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

// Ukuran huruf nama mengecil otomatis bila nama panjang
$nameLen  = mb_strlen((string) $certificate->participant_name);
$nameSize = $nameLen > 32 ? 27 : ($nameLen > 24 ? 33 : 40);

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

/*
|--------------------------------------------------------------------------
| TANDA TANGAN
| Ruang kosong di sekeliling goresan dibuang otomatis supaya tanda tangan
| tepat di tengah blok. Bila GD tidak tersedia, gambar asli dipakai apa adanya.
|--------------------------------------------------------------------------
*/
$signatureImage = null;
$disk = \Illuminate\Support\Facades\Storage::disk('local');

if ($issued && $certificate->signature_image && $disk->exists($certificate->signature_image)) {
    $sigRaw = $disk->get($certificate->signature_image);

    try {
        if (function_exists('imagecreatefromstring') && ($gd = @imagecreatefromstring($sigRaw))) {
            if (function_exists('imagepalettetotruecolor')) {
                imagepalettetotruecolor($gd);
            }

            $w = imagesx($gd);
            $h = imagesy($gd);
            $x1 = $w; $y1 = $h; $x2 = -1; $y2 = -1;

            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c      = imagecolorat($gd, $x, $y);
                    $alpha  = ($c >> 24) & 0x7F; // 0 = pekat, 127 = transparan
                    $isWhite = (($c >> 16) & 255) > 245 && (($c >> 8) & 255) > 245 && ($c & 255) > 245;

                    if ($alpha < 90 && !$isWhite) {
                        $x1 = min($x1, $x); $x2 = max($x2, $x);
                        $y1 = min($y1, $y); $y2 = max($y2, $y);
                    }
                }
            }

            if ($x2 >= $x1 && $y2 >= $y1) {
                $pad  = 4;
                $left = max(0, $x1 - $pad);
                $top  = max(0, $y1 - $pad);
                $crop = imagecrop($gd, [
                    'x'      => $left,
                    'y'      => $top,
                    'width'  => min($w, $x2 + $pad) - $left + 1,
                    'height' => min($h, $y2 + $pad) - $top + 1,
                ]);

                if ($crop !== false) {
                    imagealphablending($crop, false);
                    imagesavealpha($crop, true);
                    ob_start();
                    imagepng($crop);
                    $sigRaw = ob_get_clean();
                }
            }
        }
    } catch (\Throwable $e) {
        // pakai gambar asli
    }

    $signatureImage = 'data:image/png;base64,'.base64_encode($sigRaw);
}
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
/* ===== Huruf (file ada di public/fonts) ===== */
@font-face{font-family:'Great Vibes';font-style:normal;font-weight:normal;src:url('fonts/GreatVibes-Regular.ttf') format('truetype')}
@font-face{font-family:'Crimson Text';font-style:normal;font-weight:normal;src:url('fonts/CrimsonText-Regular.ttf') format('truetype')}
@font-face{font-family:'Crimson Text';font-style:normal;font-weight:bold;src:url('fonts/CrimsonText-Bold.ttf') format('truetype')}
@font-face{font-family:'Crimson Text';font-style:italic;font-weight:normal;src:url('fonts/CrimsonText-Italic.ttf') format('truetype')}

/* ===== Dasar halaman ===== */
@page{size:A4 landscape;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:'Crimson Text',Georgia,serif;color:#1f2937}
.sheet{width:297mm;height:210mm;position:relative;overflow:hidden;page-break-after:always}
.sheet:last-child{page-break-after:auto}
.template-bg{position:absolute;left:0;top:0;width:100%;height:100%;z-index:0}
.content{position:absolute;inset:0;z-index:1}

/*
 * CATATAN: Dompdf mengalikan line-height dengan tinggi bawaan huruf Crimson
 * (sekitar 1,4x). Karena itu line-height dibuat kecil (1 - 1,1).
 */

/* ===== Halaman 1: sertifikat ===== */
.name{position:absolute;top:45.4%;left:20.5%;right:20.5%;text-align:center;font-family:'Great Vibes',cursive;font-weight:normal;color:#075B9F;line-height:1.1}
.desc{position:absolute;top:59%;left:20%;right:20%;text-align:center;font-size:12.5pt;line-height:1.05}
.desc b{font-weight:bold;color:#0f172a}
.sign{position:absolute;left:66%;top:75%;width:24%;text-align:center;font-size:12.5pt;line-height:1}
.sign .img{height:16mm;margin:1.5mm 0 1mm}
.sign .img img{max-height:16mm;max-width:50mm}
.sign .nm{font-weight:bold;text-decoration:underline;color:#0f172a}
.footer1{position:absolute;left:35%;bottom:6%;font-size:9.5pt;color:#6b7280}

/* ===== Halaman 2: lampiran nilai ===== */
.h2title{position:absolute;top:13.2%;left:18%;right:12%;text-align:center;font-size:19pt;line-height:1;font-weight:bold;letter-spacing:.5px;color:#075B9F}
.h2sub{position:absolute;top:18.6%;left:18%;right:12%;text-align:center;font-size:11.5pt;line-height:1;color:#444}
table.nilai{position:absolute;top:23.5%;left:18%;right:13%;width:69%;border-collapse:collapse;font-size:12.5pt;line-height:1}
table.nilai th,table.nilai td{border:1px solid #9aa7b8;padding:2.4mm 3mm;text-align:left}
table.nilai th{background:rgba(7,91,159,.10);color:#075B9F;font-size:11pt;letter-spacing:.5px;text-transform:uppercase}
table.nilai td.num,table.nilai th.num{text-align:center;width:12mm}
table.nilai tr.total td{font-weight:bold;background:rgba(7,91,159,.06)}
.h2sign{position:absolute;right:11%;top:68%;width:26%;text-align:center;font-size:12.5pt;line-height:1}
.h2sign .role{margin-bottom:10mm}
.h2sign .nm{font-weight:bold;text-decoration:underline;color:#0f172a}
.footer{position:absolute;left:35%;right:8%;bottom:6%;font-size:8.5pt;line-height:1.1;color:#6b7280}
.official-number{position:absolute;top:35%;left:20%;right:20%;text-align:center;font-size:11pt}
.official-biodata{position:absolute;top:21%;left:18%;width:70%;font-size:9pt;line-height:1}
.official-group,.official-indicators{position:absolute;border-collapse:collapse;font-size:9pt;line-height:.9}
.official-group th,.official-group td,.official-indicators th,.official-indicators td{border:1px solid #9aa7b8;padding:1mm 1.5mm}
.official-group th,.official-indicators th{background:#edf3f8;color:#075B9F}
.official-group{top:28%;width:34%}.prestasi{left:18%}.etos{left:54%}
.official-final{position:absolute;top:58%;left:18%;width:70%;text-align:center;font-size:10pt;line-height:1}
.official-indicators{top:65%;left:18%;width:70%;font-size:8pt}
.official-evaluator{position:absolute;top:86%;left:18%;width:70%;font-size:8pt}
.qr-reserved{position:absolute;left:20%;top:78%;width:18mm;height:18mm}
</style>
</head>
<body>

{{-- ================= HALAMAN 1: SERTIFIKAT ================= --}}
<section class="sheet">
    <img class="template-bg" src="{{ $bg1 }}">
    <div class="content">

        @if($official)<!-- Identitas instansi sudah tercetak pada latar asli; jangan ditimpa. --><div class="official-number">Nomor: {{ $certificate->number ?: '(diisi manual saat penerbitan)' }}</div>@endif
        <div class="name" style="font-size:{{ $nameSize }}pt">{{ $certificate->participant_name }}</div>

        <div class="desc" @if($official) style="top:59%;font-size:10pt" @endif>
        @if($official)
            Diberikan kepada peserta dengan NIS/NIM/NPM <b>{{ $certificate->participant_student_id }}</b>,
            lahir di <b>{{ $certificate->participant_birth_place ?: '-' }}, {{ $fmtShort($certificate->participant_birth_date) }}</b>,
            Sekolah/Universitas <b>{{ $certificate->participant_institution }}</b>, Jurusan/Prodi <b>{{ $certificate->participant_major }}</b>,
            yang telah menyelesaikan Praktik Kerja Lapangan (PKL)/Magang pada <b>{{ $certificate->participant_unit }}</b>,
            Dinas Komunikasi, Informatika dan Statistik Kota Banjarmasin,
            periode <b>{{ $period }}</b> dengan predikat <b>{{ $certificate->evaluation_predicate ?? '-' }}</b>.
        @else
            No. Peserta <b>{{ $certificate->participant_student_id }}</b>,
            Program Studi <b>{{ $certificate->participant_major }}</b>
            dari <b>{{ $certificate->participant_institution }}</b>
            telah melaksanakan kegiatan Magang / Praktik Kerja Lapangan di
            <b>{{ $certificate->participant_unit }}</b>, Diskominfotik Kota Banjarmasin,
            selama periode <b>{{ $period }}</b>.
            Kami mengucapkan terima kasih atas kontribusi yang telah diberikan dan berharap
            pengalaman ini dapat bermanfaat untuk pengembangan karier di masa depan.
        @endif
        </div>

        <div class="qr-reserved"></div>
        <div class="sign">
            <div class="role">Banjarmasin, {{ $fmt($certificate->document_date) }}<br>{{ $signatory['title'] }}</div>
            <div class="img">@if($signatureImage)<img src="{{ $signatureImage }}">@endif</div>
            <div class="nm">{{ $signatory['name'] }}</div>
            <div>@if($signatory['nip'])NIP. {{ $signatory['nip'] }}@endif</div>
        </div>

        <div class="footer1">{{ $issued ? 'DEMO · BUKAN TTE RESMI' : 'DRAFT · BELUM DITERBITKAN' }}</div>

    </div>
</section>

{{-- ================= HALAMAN 2: LAMPIRAN NILAI ================= --}}
<section class="sheet">
    <img class="template-bg" src="{{ $bg2 }}">
    <div class="content">

        <div class="h2title">LAMPIRAN NILAI EVALUASI MAGANG</div>
        <div class="h2sub">Lampiran sertifikat nomor {{ $certificate->number ?: '(akan diisi saat penerbitan)' }} a.n. {{ $certificate->participant_name }}</div>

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

        <div class="h2sign">
            <div class="role">Banjarmasin, {{ $fmt($certificate->document_date) }}<br>Evaluator / Pembimbing Lapangan</div>
            <div class="nm">{{ $certificate->evaluation_supervisor ?? '-' }}</div>
            <div>@if($certificate->evaluation_supervisor_nip)NIP. {{ $certificate->evaluation_supervisor_nip }}@endif</div>
        </div>

        @endif
        <div class="footer">{{ $certificate->reference_code }} · Lampiran Penilaian · Verifikasi: {{ rtrim(config('app.url'), '/') }}/verifikasi/t/{{ $certificate->access_token }}</div>

    </div>
</section>

</body>
</html>
