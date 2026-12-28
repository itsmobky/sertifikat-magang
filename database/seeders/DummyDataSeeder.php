<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Setting;
use App\Support\Evaluation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeder data dummy untuk demo/presentasi.
 *
 * Sengaja hanya berisi data jelas fiktif: nama "Dummy Peserta", NIM/NIS
 * berawalan DUMMY-, email @example.test, institusi "Universitas Demo",
 * dan catatan penanda demo. Tidak ada data orang nyata.
 *
 * Tidak membuat akun pengguna: DatabaseSeeder sengaja dikosongkan agar
 * tidak ada kredensial demo yang bisa diimpor; akun admin/petugas dibuat
 * manual melalui registrasi.
 *
 * Jalankan manual (tidak dipanggil dari DatabaseSeeder):
 *   php artisan db:seed --class=DummyDataSeeder
 * Seeder ini idempoten: dijalankan ulang, data dummy tidak digandakan.
 * JANGAN dijalankan pada database mitra yang sudah berisi data nyata.
 */
class DummyDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            // Peserta aktif (magang belum selesai): tidak punya sertifikat.
            $this->participant('001', 'Dummy Peserta A', 'Universitas Demo A', [
                'start_date' => '2026-11-02',
                'end_date' => '2027-01-29',
                'completed_at' => null,
            ]);

            // Draft: dibuat lewat alur draft resmi (versi konten 2), tanpa
            // nilai evaluasi dan tanpa penandatangan (diisi saat terbit).
            $b = $this->participant('002', 'Dummy Peserta B', 'Universitas Demo B', [
                'start_date' => '2026-06-01',
                'end_date' => '2026-08-31',
                'completed_at' => '2026-09-01 09:00:00',
            ]);
            $this->certificate('DRAFT-SEEDB0000000001', 'Draft', $b, [
                'document_date' => '2026-09-05',
            ]);

            // Diajukan: nilai evaluasi sudah diisi, menunggu persetujuan.
            $c = $this->participant('003', 'Dummy Peserta C', 'Universitas Demo C', [
                'start_date' => '2026-05-04',
                'end_date' => '2026-07-31',
                'completed_at' => '2026-08-03 09:00:00',
            ]);
            $this->certificate('DRAFT-SEEDC0000000001', 'Diajukan', $c, [
                'document_date' => '2026-09-20',
                ...$this->evaluation(['Cukup' => [62, 58, 64, 60, 61, 63, 59, 60, 62, 58]]),
            ]);

            // Disetujui: siap diterbitkan, penandatangan diisi saat terbit.
            $d = $this->participant('004', 'Dummy Peserta D', 'Universitas Demo D', [
                'start_date' => '2026-03-02',
                'end_date' => '2026-05-29',
                'completed_at' => '2026-06-01 09:00:00',
            ]);
            $this->certificate('DRAFT-SEEDD0000000001', 'Disetujui', $d, [
                'document_date' => '2026-10-01',
                ...$this->evaluation(['Baik' => [80, 78, 82, 76, 79, 81, 77, 83, 78, 80]]),
            ]);

            // Terbit: lengkap (nomor manual, penandatangan dari default
            // pengaturan, token shareable dibuat acak seperti alur terbit).
            $e = $this->participant('005', 'Dummy Peserta E', 'Universitas Demo E', [
                'start_date' => '2026-07-01',
                'end_date' => '2026-09-25',
                'completed_at' => '2026-09-28 09:00:00',
            ]);
            $this->issued('DEMO/SERTIKA/2026/0001', $e, [
                'document_date' => '2026-10-10',
                'issued_at' => '2026-10-10 10:00:00',
                ...$this->evaluation(['Baik Sekali' => [90, 88, 92, 86, 89, 91, 87, 93, 85, 90]]),
            ]);

            // Dicabut: peserta sudah diarsipkan; token shareable tetap ada
            // di database tetapi otomatis mati karena status bukan Terbit.
            $f = $this->participant('006', 'Dummy Peserta F', 'Universitas Demo F', [
                'start_date' => '2026-02-02',
                'end_date' => '2026-04-30',
                'completed_at' => '2026-05-04 09:00:00',
                'archived' => true,
            ]);
            $this->issued('DEMO/SERTIKA/2026/0002', $f, [
                'document_date' => '2026-08-25',
                'issued_at' => '2026-08-28 09:00:00',
                'status' => 'Dicabut',
                'revoked_at' => '2026-09-15 14:00:00',
                'revocation_reason' => 'Data dummy: contoh pencabutan karena nomor dokumen ganda pada demo.',
                ...$this->evaluation(['Baik' => [78, 72, 80, 74, 76, 77, 73, 79, 75, 71]]),
            ]);
        });
    }

    /** Peserta dummy idempoten: kunci pencarian adalah student_id DUMMY-. */
    private function participant(string $suffix, string $name, string $institution, array $overrides = []): Participant
    {
        return Participant::firstOrCreate(
            ['student_id' => 'DUMMY-'.$suffix],
            array_merge([
                'name' => $name,
                'institution' => $institution,
                'major' => 'Sistem Informasi (Demo)',
                'email' => 'dummy-'.mb_strtolower($suffix).'@example.test',
                'unit' => 'Bidang Demo',
                'supervisor' => 'Evaluator Demo',
                'notes' => 'Data dummy untuk demo/presentasi — bukan data peserta nyata.',
                'archived' => false,
                'birth_place' => 'Kota Demo',
                'birth_date' => '2004-05-10',
            ], $overrides)
        );
    }

    /**
     * Sertifikat dummy idempoten (Draft/Diajukan/Disetujui, tanpa nomor).
     * Kode referensi tetap dan jelas dummy sehingga rerun tidak menggandakan.
     */
    private function certificate(string $referenceCode, string $status, Participant $p, array $overrides = []): Certificate
    {
        return Certificate::firstOrCreate(
            ['reference_code' => $referenceCode],
            array_merge($this->payload($status, $p), [
                'content_version' => 2,
                'reference_code' => $referenceCode,
            ], $overrides)
        );
    }

    /**
     * Sertifikat terbit/cabut idempoten: kunci pencarian adalah nomor unik.
     * Kode referensi mengikuti format alur terbit (CERT-DEMO-{id}-{suffix}),
     * access_token dibuat acak Str::random(43) seperti endpoint terbit —
     * bukan nilai tetap yang terlihat seperti kredensial nyata di repo.
     */
    private function issued(string $number, Participant $p, array $overrides = []): Certificate
    {
        $certificate = Certificate::firstOrCreate(
            ['number' => $number],
            array_merge($this->payload('Terbit', $p), [
                'content_version' => 2,
                'number' => $number,
                // Kode referensi sementara; setelah baris ada, diganti ke
                // format alur terbit CERT-DEMO-{id}-SEED01 (lihat di bawah).
                'reference_code' => 'SEEDTMP-'.Str::upper(Str::random(16)),
                'access_token' => Str::random(43),
                'signatory_name' => Setting::getValue('signatory_name', 'Nama Penandatangan'),
                'signatory_title' => Setting::getValue('signatory_title', 'Jabatan Penandatangan'),
                'signatory_nip' => Setting::getValue('signatory_nip') ?: null,
            ], $overrides)
        );

        if ($certificate->wasRecentlyCreated) {
            $certificate->update(['reference_code' => 'CERT-DEMO-'.$certificate->id.'-SEED01']);
        }

        return $certificate;
    }

    /** Snapshot identitas peserta seperti yang dibuat storeDraft. */
    private function payload(string $status, Participant $p): array
    {
        return [
            'participant_id' => $p->id,
            'status' => $status,
            'institution_identity' => 'Diskominfotik Kota Banjarmasin',
            'participant_name' => $p->name,
            'participant_student_id' => $p->student_id,
            'participant_institution' => $p->institution,
            'participant_major' => $p->major,
            'participant_unit' => $p->unit,
            'participant_start_date' => $p->start_date,
            'participant_end_date' => $p->end_date,
            'participant_birth_place' => $p->birth_place,
            'participant_birth_date' => $p->birth_date,
        ];
    }

    /**
     * Nilai evaluasi dummy: sepuluh komponen resmi diberi skor; nilai
     * akhir dan predikat dihitung lewat App\Support\Evaluation (satu
     * sumber kebenaran yang sama dengan formulir dan lampiran PDF).
     *
     * @param  array<string, list<float|int>>  $byPredicate  nama predikat => 10 skor
     */
    private function evaluation(array $byPredicate): array
    {
        $scores = reset($byPredicate);
        $items = array_map(
            fn (array $item, $score) => ['name' => $item['name'], 'group' => $item['group'], 'score' => $score],
            Evaluation::normalizeItems(null),
            $scores
        );
        $final = Evaluation::finalAverage($items);

        return [
            'evaluation_items' => $items,
            'evaluation_final' => $final,
            'evaluation_predicate' => Evaluation::predicate($final),
            'evaluation_supervisor' => 'Evaluator Demo',
            'evaluation_supervisor_nip' => null,
        ];
    }
}
