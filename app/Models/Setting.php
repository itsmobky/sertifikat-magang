<?php

namespace App\Models;

class Setting extends \Illuminate\Database\Eloquent\Model
{
    protected $fillable = ['key', 'value'];

    public $timestamps = false;

    public static function getValue(string $key, $default = null)
    {
        return self::where('key', $key)->value('value') ?? $default;
    }
}
