<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('certificates', fn(Blueprint $t) => $t->text('signature_text')->nullable()); }
 public function down(): void { Schema::table('certificates', fn(Blueprint $t) => $t->dropColumn('signature_text')); }
};
