<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('participants', function (Blueprint $t) {
            $t->timestamp('completed_at')->nullable()->after('archived');
        });
    }
    public function down(): void {
        Schema::table('participants', function (Blueprint $t) {
            $t->dropColumn('completed_at');
        });
    }
};
