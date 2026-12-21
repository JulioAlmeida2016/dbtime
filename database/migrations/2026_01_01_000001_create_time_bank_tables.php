<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->string('password'); $table->string('role')->default('admin');
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('registration')->unique();
            $table->string('email')->nullable(); $table->string('department')->nullable();
            $table->string('job_title')->nullable(); $table->date('admission_date')->nullable();
            $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->unique()->after('role')->constrained()->nullOnDelete();
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id(); $table->date('date')->index(); $table->string('name');
            $table->enum('scope', ['national', 'state', 'municipal'])->default('municipal');
            $table->string('municipality')->nullable(); $table->char('state', 2)->nullable(); $table->timestamps();
        });
        Schema::create('work_sessions', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->dateTime('started_at'); $table->dateTime('ended_at'); $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); $table->index(['employee_id', 'started_at']);
        });
        Schema::create('compensation_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('requested_for'); $table->unsignedInteger('requested_minutes');
            $table->string('kind')->default('time_off'); $table->string('status')->default('pending');
            $table->text('reason')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable(); $table->timestamps();
        });
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('compensation_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('type'); $table->unsignedInteger('minutes'); $table->integer('signed_minutes');
            $table->string('description'); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); $table->index(['employee_id', 'created_at']);
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action'); $table->string('subject_type')->nullable(); $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable(); $table->timestamps(); $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs'); Schema::dropIfExists('bank_transactions'); Schema::dropIfExists('work_sessions');
        Schema::dropIfExists('compensation_requests'); Schema::dropIfExists('holidays');
        Schema::dropIfExists('users'); Schema::dropIfExists('employees');
    }
};
