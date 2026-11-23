<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('certificates', function (Blueprint $table) {
            $table->unsignedTinyInteger('content_version')->default(1);
        });
    }
    public function down(): void {
        Schema::table('certificates', fn (Blueprint $table) => $table->dropColumn('content_version'));
    }
};
