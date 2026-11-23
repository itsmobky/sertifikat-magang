<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Certificate extends Model
{
    protected $guarded = ['id'];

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
