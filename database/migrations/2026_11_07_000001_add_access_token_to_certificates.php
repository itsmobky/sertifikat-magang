<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $t) {
            $t->string('access_token', 64)->nullable()->unique()->after('reference_code');
        });

        // Backfill: sertifikat resmi yang sudah ada mendapat token shareable.
        foreach (DB::table('certificates')->whereNotNull('number')->whereNull('access_token')->cursor() as $c) {
            DB::table('certificates')->where('id', $c->id)->update(['access_token' => Str::random(43)]);
        }
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $t) {
            $t->dropColumn('access_token');
        });
    }
};
