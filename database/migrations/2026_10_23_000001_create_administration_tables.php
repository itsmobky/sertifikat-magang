<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'student_id', 'institution', 'major', 'email', 'unit'] as $f) {
                $t->string($f);
            }$t->date('start_date');
            $t->date('end_date');
            $t->string('supervisor')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('archived')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('certificates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('participant_id')->constrained()->restrictOnDelete();
            $t->string('reference_code', 64)->unique();
            $t->string('number')->nullable()->unique();
            $t->string('status')->default('Draft');
            $t->timestamp('issued_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->text('revocation_reason')->nullable();
            $t->foreignId('replacement_id')->nullable()->constrained('certificates')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->string('subject_type');
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->text('description');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('participants');
    }
};
