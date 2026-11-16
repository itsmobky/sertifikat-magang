<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('certificates', function (Blueprint $t) {
            $t->string('signature_image')->nullable()->after('signature_text');
        });
    }
    public function down(): void {
        Schema::table('certificates', function (Blueprint $t) {
            $t->dropColumn('signature_image');
        });
    }
};
