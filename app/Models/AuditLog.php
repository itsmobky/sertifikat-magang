<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, Model $subject, string $description, ?int $userId = null): void
    {
        static::create(['user_id' => $userId ?? auth()->id(), 'action' => $action, 'subject_type' => class_basename($subject), 'subject_id' => $subject->id, 'description' => $description]);
    }
}
