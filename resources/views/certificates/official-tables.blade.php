@php $averages = \App\Support\Evaluation::groupAverages($items); @endphp
<div class="official-biodata">NIS/NIM/NPM: {{ $certificate->participant_student_id }} · Sekolah/Universitas: {{ $certificate->participant_institution }}<br>Jurusan/Prodi: {{ $certificate->participant_major }} · Penempatan: {{ $certificate->participant_unit }}</div>
@foreach(\App\Support\Evaluation::GROUPS as $group=>$label)
<table class="official-group {{ $group }}">
<thead><tr><th colspan="4">{{ $label }}</th></tr><tr><th>No</th><th>Komponen Penilaian</th><th>Nilai</th><th>Predikat</th></tr></thead>
<tbody>
@foreach(array_values(array_filter($items, fn($i)=>($i['group']??null)===$group)) as $i=>$item)
<tr><td>{{ $i+1 }}</td><td>{{ $item['name'] }}</td><td>{{ $item['score'] ?? '-' }}</td><td>{{ $pred($item['score']) }}</td></tr>
@endforeach
<tr><th colspan="2">Rata-rata</th><th>{{ $averages[$group] !== null ? number_format($averages[$group],2,',','.') : '-' }}</th><th>{{ $pred($averages[$group]) }}</th></tr>
</tbody></table>
@endforeach
<div class="official-final"><b>NILAI AKHIR {{ $certificate->evaluation_final ?? '-' }} | {{ $certificate->evaluation_predicate ?? '-' }}</b><br>Rata-rata dari Nilai Prestasi dan Nilai Etos Kerja</div>
<table class="official-indicators"><thead><tr><th>No</th><th>Indikator</th><th>Nilai</th><th>Kwalifikasi</th></tr></thead><tbody>
@foreach(\App\Support\Evaluation::indicators() as $i=>$row)<tr><td>{{ $i+1 }}</td><td>{{ $row[0] }}</td><td style="white-space:nowrap">{{ $row[1] }}</td><td style="white-space:nowrap">{{ $row[2] }}</td></tr>@endforeach
</tbody></table>
<div class="official-evaluator">Evaluator / Pembimbing Lapangan: {{ $certificate->evaluation_supervisor ?? '-' }} @if($certificate->evaluation_supervisor_nip) · NIP. {{ $certificate->evaluation_supervisor_nip }}@endif</div>
