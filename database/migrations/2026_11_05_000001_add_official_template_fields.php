<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('participants', function(Blueprint $t){ $t->string('birth_place')->nullable(); $t->date('birth_date')->nullable(); }); Schema::table('certificates', function(Blueprint $t){ $t->string('institution_identity')->default('Diskominfotik Kota Banjarmasin'); $t->string('participant_birth_place')->nullable(); $t->date('participant_birth_date')->nullable(); $t->string('signatory_nip')->nullable(); $t->string('evaluation_supervisor')->nullable(); $t->string('evaluation_supervisor_nip')->nullable(); $t->json('evaluation_items')->nullable(); $t->decimal('evaluation_final',5,2)->nullable(); $t->string('evaluation_predicate')->nullable(); }); }
 public function down(): void { Schema::table('certificates', function(Blueprint $t){ foreach(['institution_identity','signatory_nip','evaluation_supervisor','evaluation_supervisor_nip','evaluation_items','evaluation_final','evaluation_predicate'] as $c) $t->dropColumn($c); }); Schema::table('participants', function(Blueprint $t){ $t->dropColumn(['birth_place','birth_date']); }); }
};