<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CertificateController extends Controller
{
    /** Buat sertifikat berstatus Draft untuk satu peserta. */
    public function store(Participant $pesertum)
    {
        $certificate = DB::transaction(function () use ($pesertum) {
            $participant = Participant::lockForUpdate()->findOrFail($pesertum->id);
            $this->ensureCanCreate($participant, checkFinished: true);

            $certificate = Certificate::create([
                'participant_id' => $participant->id,
                'reference_code' => Certificate::generateReference(),
                'status' => Certificate::DRAFT,
            ]);
            AuditLog::record('Buat sertifikat', $certificate, 'Draft untuk '.$participant->name.' ('.$certificate->reference_code.')');

            return $certificate;
        });

        return redirect()->route('certificates.show', $certificate)->with('success', 'Draft sertifikat dibuat. Periksa data, lalu terbitkan.');
    }

    /** Draft -> Terbit. Nomor dibuat saat diterbitkan. */
    public function publish(Certificate $certificate)
    {
        DB::transaction(function () use ($certificate) {
            $c = Certificate::lockForUpdate()->findOrFail($certificate->id);
            $this->ensureStatus($c, Certificate::DRAFT, 'Hanya sertifikat berstatus Draft yang dapat diterbitkan.');

            $c->update(['number' => Certificate::nextNumber(), 'status' => Certificate::ISSUED, 'issued_at' => now()]);
            AuditLog::record('Terbitkan sertifikat', $c, 'Nomor '.$c->number);
        });

        return back()->with('success', 'Sertifikat diterbitkan.');
    }

    /** Terbit -> Dicabut. Alasan wajib dan tersimpan di riwayat. */
    public function revoke(Request $r, Certificate $certificate)
    {
        $v = $r->validate(['revocation_reason' => 'required|string|min:10|max:500']);

        DB::transaction(function () use ($certificate, $v) {
            $c = Certificate::lockForUpdate()->findOrFail($certificate->id);
            $this->ensureStatus($c, Certificate::ISSUED, 'Hanya sertifikat berstatus Terbit yang dapat dicabut.');

            $c->update(['status' => Certificate::REVOKED, 'revoked_at' => now(), 'revocation_reason' => $v['revocation_reason']]);
            AuditLog::record('Cabut sertifikat', $c, 'Alasan: '.$v['revocation_reason']);
        });

        return back()->with('success', 'Sertifikat dicabut. Dokumen tidak berlaku.');
    }

    /** Sertifikat Dicabut -> buat Draft pengganti dan tautkan lewat replacement_id. */
    public function reissue(Certificate $certificate)
    {
        $new = DB::transaction(function () use ($certificate) {
            $old = Certificate::lockForUpdate()->findOrFail($certificate->id);
            $this->ensureStatus($old, Certificate::REVOKED, 'Pengganti hanya dapat dibuat dari sertifikat yang sudah dicabut.');
            if ($old->replacement_id) {
                throw ValidationException::withMessages(['certificate' => 'Sertifikat ini sudah memiliki pengganti.']);
            }

            $participant = Participant::lockForUpdate()->findOrFail($old->participant_id);
            $this->ensureCanCreate($participant, checkFinished: false);

            $new = Certificate::create([
                'participant_id' => $participant->id,
                'reference_code' => Certificate::generateReference(),
                'status' => Certificate::DRAFT,
            ]);
            $old->update(['replacement_id' => $new->id]);
            AuditLog::record('Buat sertifikat pengganti', $new, 'Menggantikan '.$old->reference_code);
            AuditLog::record('Pengganti dibuat', $old, 'Draft pengganti: '.$new->reference_code);

            return $new;
        });

        return redirect()->route('certificates.show', $new)->with('success', 'Draft sertifikat pengganti dibuat.');
    }

    /** Hapus Draft yang salah buat. Sertifikat Terbit/Dicabut tidak boleh dihapus. */
    public function destroy(Certificate $certificate)
    {
        $participantId = $certificate->participant_id;

        DB::transaction(function () use ($certificate) {
            $c = Certificate::lockForUpdate()->findOrFail($certificate->id);
            $this->ensureStatus($c, Certificate::DRAFT, 'Hanya Draft yang dapat dihapus. Gunakan pencabutan untuk sertifikat terbit.');

            AuditLog::record('Hapus draft sertifikat', $c, $c->reference_code);
            $c->delete();
        });

        return redirect()->route('peserta.show', $participantId)->with('success', 'Draft sertifikat dihapus.');
    }

    private function ensureStatus(Certificate $c, string $expected, string $message): void
    {
        if ($c->status !== $expected) {
            throw ValidationException::withMessages(['certificate' => $message]);
        }
    }

    private function ensureCanCreate(Participant $p, bool $checkFinished): void
    {
        if ($p->archived) {
            throw ValidationException::withMessages(['certificate' => 'Peserta diarsipkan. Aktifkan kembali sebelum membuat sertifikat.']);
        }
        if ($checkFinished && config('sertika.require_finished') && $p->end_date->copy()->endOfDay()->isFuture()) {
            throw ValidationException::withMessages(['certificate' => 'Masa magang belum selesai (berakhir '.$p->end_date->format('d M Y').').']);
        }
        if ($p->certificates()->whereIn('status', Certificate::ACTIVE)->exists()) {
            throw ValidationException::withMessages(['certificate' => 'Peserta ini sudah memiliki sertifikat yang masih berjalan (Draft/Terbit).']);
        }
    }
}
