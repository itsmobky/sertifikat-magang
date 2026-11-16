<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Seed default signatory
        \DB::table('settings')->insert([
            ['key' => 'signatory_name', 'value' => 'Nama Penandatangan'],
            ['key' => 'signatory_title', 'value' => 'Jabatan Penandatangan'],
            ['key' => 'signatory_nip', 'value' => ''],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
