<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $table) {
            $table->id(); $table->string('name', 100)->unique(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('doctors', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('specialty_id')->constrained()->restrictOnDelete(); $table->text('bio')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0); $table->timestamps();
        });
        Schema::create('schedules', function (Blueprint $table) {
            $table->id(); $table->foreignId('doctor_id')->constrained()->cascadeOnDelete(); $table->unsignedTinyInteger('weekday');
            $table->time('start_time'); $table->time('end_time'); $table->unsignedSmallInteger('slot_duration')->default(30);
            $table->boolean('is_day_off')->default(false); $table->timestamps(); $table->unique(['doctor_id', 'weekday']);
        });
        Schema::create('doctor_leaves', function (Blueprint $table) {
            $table->id(); $table->foreignId('doctor_id')->constrained()->cascadeOnDelete(); $table->date('leave_date');
            $table->string('reason')->nullable(); $table->timestamps(); $table->unique(['doctor_id', 'leave_date']);
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id(); $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete(); $table->date('appointment_date');
            $table->time('start_time'); $table->time('end_time');
            $table->enum('status', ['pending','confirmed','rejected','cancelled','completed'])->default('pending');
            $table->text('reason')->nullable(); $table->boolean('active_flag')->nullable()->default(true);
            $table->timestamps(); $table->unique(['doctor_id','appointment_date','start_time','active_flag'], 'uq_active_doctor_slot');
            $table->index(['patient_id','appointment_date']); $table->index(['doctor_id','appointment_date','status']);
        });
        Schema::create('clinic_notifications', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete(); $table->string('type', 32);
            $table->text('message'); $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_notifications'); Schema::dropIfExists('appointments'); Schema::dropIfExists('doctor_leaves');
        Schema::dropIfExists('schedules'); Schema::dropIfExists('doctors'); Schema::dropIfExists('specialties');
    }
};
