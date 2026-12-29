<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Certificate extends Model
{
    /**
     * Fillable eksplisit (sebelumnya $guarded=['id']): mencakup persis kolom
     * yang ditulis alur aplikasi/seeder. Kolom status/number/access_token
     * tetap di sini karena memang ditulis via endpoint workflow dan seeder;
     * unknown attribute kini di-drop diam-diam, bukan error SQL.
     */
    protected $fillable = [
        'participant_id',
        'reference_code',
        'number',
        'status',
        'issued_at',
        'revoked_at',
        'revocation_reason',
        'replacement_id',
        'institution_identity',
        'document_date',
        'participant_name',
        'participant_student_id',
        'participant_institution',
        'participant_major',
        'participant_unit',
        'participant_start_date',
        'participant_end_date',
        'participant_birth_place',
        'participant_birth_date',
        'signatory_name',
        'signatory_title',
        'signatory_nip',
        'signature_text',
        'signature_image',
        'evaluation_supervisor',
        'evaluation_supervisor_nip',
        'evaluation_items',
        'evaluation_final',
        'evaluation_predicate',
        'access_token',
        'content_version',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime', 'document_date' => 'date', 'participant_birth_date' => 'date', 'participant_start_date' => 'date', 'participant_end_date' => 'date', 'evaluation_items' => 'array', 'evaluation_final' => 'decimal:2'];
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class)->withTrashed();
    }

    public function replacement()
    {
        return $this->belongsTo(self::class, 'replacement_id');
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $prefix = "DEMO/MAGANG/{$year}/";

        // Atomic: ambil nomor terakhir di dalam transaksi + lock agar dua
        // penerbitan bersamaan tidak menghasilkan nomor duplikat.
        return DB::transaction(function () use ($prefix) {
            $last = static::where('number', 'like', $prefix.'%')
                ->orderByDesc('number')
                ->lockForUpdate()
                ->value('number');
            $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

            return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        });
    }
}
