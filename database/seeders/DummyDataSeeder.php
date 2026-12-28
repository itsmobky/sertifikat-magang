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
 * Seeder data contoh fiktif realistis untuk demo/presentasi.
 *
 * Seluruh isi adalah rekaan: nama peserta dan pembimbing umum namun tidak
 * merujuk orang tertentu, NIM/NPM memakai pola umum namun bukan nomor
 * mahasiswa nyata, email memakai domain institusi rekaan yang tidak
 * terdaftar (tidak dapat dikirim atau diterima), pejabat penandatangan
 * dan NIP rekaan. Tidak ada data pribadi orang nyata.
 *
 * Tidak membuat akun pengguna: DatabaseSeeder sengaja dikosongkan agar
 * tidak ada kredensial bawaan; akun admin/petugas dibuat manual melalui
 * registrasi.
 *
 * Jalankan manual (tidak dipanggil dari DatabaseSeeder):
 *   php artisan db:seed --class=DummyDataSeeder
 * Seeder ini idempoten: dijalankan ulang, data contoh tidak digandakan.
 * JANGAN dijalankan pada database mitra yang sudah berisi data nyata.
 */
class DummyDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            // Pejabat penandatangan contoh: hanya menimpa bila pengaturan
            // masih kosong/masih teks placeholder, agar tidak mengubah
            // pengaturan yang sudah diisi pengguna.
            $this->defaultSetting('signatory_name', 'Muhsin Hanafi, S.Kom., M.T.I.', ['Nama Penandatangan']);
            $this->defaultSetting('signatory_title', 'Kepala Dinas Komunikasi, Informatika, Persandian dan Statistik Kota Banjarmasin', ['Jabatan Penandatangan']);
            $this->defaultSetting('signatory_nip', '19790218 201012 1 001', ['']);

            // Peserta aktif (magang belum selesai): tidak punya sertifikat.
            $this->participant('2310123001', 'Andi Pratama', 'Universitas Lambung Mangkurat', [
                'email' => 'andi.pratama@student.univlmbjm.ac.id',
                'unit' => 'Bidang Pengelolaan Teknologi Informasi dan Persandian',
                'supervisor' => 'Hendri Wibowo, S.Kom.',
                'notes' => 'Aktif mengikuti kegiatan magang.',
                'birth_place' => 'Banjarmasin',
                'birth_date' => '2004-03-17',
                'start_date' => '2026-11-02',
                'end_date' => '2027-01-29',
                'completed_at' => null,
            ]);

            // Draft: dibuat lewat alur draft resmi (versi konten 2), tanpa
            // nilai evaluasi dan tanpa penandatangan (diisi saat terbit).
            $b = $this->participant('2105111020', 'Siti Nurhaliza Fadhilah', 'Politeknik Negeri Banjarmasin', [
                'email' => 'siti.nurhaliza@student.politabanjarmasin.ac.id',
                'unit' => 'Bidang Informatika dan Aplikasi Pemerintahan',
                'supervisor' => 'Nurhayati Sari, S.T., M.Kom.',
                'notes' => '',
                'birth_place' => 'Barabai',
                'birth_date' => '2004-07-02',
                'start_date' => '2026-07-01',
                'end_date' => '2026-09-25',
                'completed_at' => '2026-09-28 09:00:00',
            ]);
            $this->certificate('DRAFT-SEED2026002', 'Draft', $b, [
                'document_date' => '2026-10-06',
            ]);

            // Diajukan: nilai evaluasi sudah diisi, menunggu persetujuan.
            $c = $this->participant('1904110075', 'Muhammad Rizky Ramadhan', 'Universitas Islam Kalimantan Banjarmasin', [
                'email' => 'muhammad.rizky@student.univislamkaltim.ac.id',
                'unit' => 'Bidang Statistik dan Digitalisasi Data',
                'supervisor' => 'Rangga Aditya, S.Kom.',
                'notes' => 'Aktif mengikuti kegiatan magang.',
                'birth_place' => 'Martapura',
                'birth_date' => '2002-11-25',
                'start_date' => '2026-06-01',
                'end_date' => '2026-08-31',
                'completed_at' => '2026-09-01 09:00:00',
            ]);
            $this->certificate('DRAFT-SEED2026003', 'Diajukan', $c, [
                'document_date' => '2026-10-14',
                ...$this->evaluation($c, ['Cukup' => [62, 58, 64, 60, 61, 63, 59, 60, 62, 58]]),
            ]);

            // Disetujui: siap diterbitkan, penandatangan diisi saat terbit.
            $d = $this->participant('2110631020', 'Dewi Angraini', 'Universitas Teknologi Banjarmasin', [
                'email' => 'dewi.angraini@student.univteknobjm.ac.id',
                'unit' => 'Bidang Komunikasi Publik dan Media Informasi',
                'supervisor' => 'Laila Fitriani, S.Si.',
                'notes' => 'Membantu penyusunan aplikasi layanan publik.',
                'birth_place' => 'Amuntai',
                'birth_date' => '2004-01-30',
                'start_date' => '2026-05-04',
                'end_date' => '2026-07-31',
                'completed_at' => '2026-08-03 09:00:00',
            ]);
            $this->certificate('DRAFT-SEED2026004', 'Disetujui', $d, [
                'document_date' => '2026-10-20',
                ...$this->evaluation($d, ['Baik' => [80, 78, 82, 76, 79, 81, 77, 83, 78, 80]]),
            ]);

            // Terbit: lengkap (nomor manual, penandatangan dari default
            // pengaturan, token shareable dibuat acak seperti alur terbit).
            $e = $this->participant('2009150028', 'Fajar Setiawan', 'STMIK Kalimantan Banjarmasin', [
                'email' => 'fajar.setiawan@student.stmikkaltimbjm.ac.id',
                'unit' => 'Bidang Pengelolaan Teknologi Informasi dan Persandian',
                'supervisor' => 'Ahmad Zaenal, S.Kom.',
                'notes' => '',
                'birth_place' => 'Tanjung',
                'birth_date' => '2003-05-19',
                'start_date' => '2026-07-06',
                'end_date' => '2026-10-02',
                'completed_at' => '2026-10-05 09:00:00',
            ]);
            $this->issued('800.1.12.8/0157/DISKOMINFOTIK/XI/2026', $e, [
                'document_date' => '2026-11-05',
                'issued_at' => '2026-11-05 10:00:00',
                ...$this->evaluation($e, ['Baik Sekali' => [90, 88, 92, 86, 89, 91, 87, 93, 85, 90]]),
            ]);

            // Dicabut: peserta sudah diarsipkan; token shareable tetap ada
            // di database tetapi otomatis mati karena status bukan Terbit.
            $f = $this->participant('2110150052', 'Nurul Hidayah', 'Politeknik Negeri Tanah Laut', [
                'email' => 'nurul.hidayah@student.politalabjm.ac.id',
                'unit' => 'Bidang Persandian dan Arsip',
                'supervisor' => 'Maya Sariwati, S.Pd.',
                'notes' => 'Aktif mengikuti kegiatan magang.',
                'birth_place' => 'Pelaihari',
                'birth_date' => '2004-09-08',
                'start_date' => '2026-08-03',
                'end_date' => '2026-10-30',
                'completed_at' => '2026-11-02 09:00:00',
                'archived' => true,
            ]);
            $this->issued('800.1.12.8/0158/DISKOMINFOTIK/XI/2026', $f, [
                'document_date' => '2026-11-10',
                'issued_at' => '2026-11-12 09:00:00',
                'status' => 'Dicabut',
                'revoked_at' => '2026-12-08 14:00:00',
                'revocation_reason' => 'Nomor dokumen tercantum ganda pada daftar pengarsipan; sertifikat dicabut untuk diterbitkan ulang dengan nomor yang benar.',
                ...$this->evaluation($f, ['Baik' => [78, 72, 80, 74, 76, 77, 73, 79, 75, 71]]),
            ]);
        });
    }

    /** Peserta contoh idempoten: kunci pencarian adalah NIM/NPM. */
    private function participant(string $studentId, string $name, string $institution, array $overrides = []): Participant
    {
        return Participant::firstOrCreate(
            ['student_id' => $studentId],
            array_merge([
                'name' => $name,
                'institution' => $institution,
                'major' => 'Sistem Informasi',
                'unit' => 'Bidang Pengelolaan Teknologi Informasi dan Persandian',
                'notes' => '',
                'archived' => false,
            ], $overrides)
        );
    }

    /**
     * Sertifikat contoh idempoten (Draft/Diajukan/Disetujui, tanpa nomor).
     * Kode referensi tetap mengikuti format alur draft sehingga rerun
     * tidak menggandakan.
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
     * Nilai evaluasi contoh: sepuluh komponen resmi diberi skor; nilai
     * akhir dan predikat dihitung lewat App\Support\Evaluation (satu
     * sumber kebenaran yang sama dengan formulir dan lampiran PDF).
     *
     * @param  array<string, list<float|int>>  $byPredicate  nama predikat => 10 skor
     */
    private function evaluation(Participant $p, array $byPredicate): array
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
            'evaluation_supervisor' => $p->supervisor,
            'evaluation_supervisor_nip' => null,
        ];
    }

    /**
     * Isi default pengaturan pejabat hanya bila nilainya masih kosong atau
     * masih placeholder bawaan migrasi; pengaturan yang sudah diisi pengguna
     * tidak diubah.
     */
    private function defaultSetting(string $key, string $value, array $placeholders): void
    {
        $current = Setting::where('key', $key)->value('value');

        if ($current === null || trim((string) $current) === '' || in_array($current, $placeholders, true)) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
