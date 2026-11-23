<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Participant extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'student_id', 'institution', 'major', 'email', 'unit', 'start_date', 'end_date', 'supervisor', 'notes', 'archived', 'completed_at', 'birth_place', 'birth_date'];

    protected function casts(): array
    {
        return ['archived' => 'boolean', 'birth_date' => 'date', 'start_date' => 'date', 'end_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function isCompleted(): bool
    {
        return ! is_null($this->completed_at);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }
}
