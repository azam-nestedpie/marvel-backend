<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public Digital Academy registrations.
     * status: pending | approved | enrolled | completed | rejected | cancelled
     * payment_status: unpaid | partial | paid | refunded
     */
    public function up(): void
    {
        Schema::create('student_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name', 150);
            $table->string('email');
            $table->string('phone', 30);
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('education_level', 100)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('preferred_mode', 20)->nullable();
            $table->text('prior_experience')->nullable();
            $table->text('goals')->nullable();
            $table->string('how_heard', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('payment_status', 20)->default('unpaid');
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['course_id', 'status']);
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_registrations');
    }
};
