<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client project request system (quote requests).
     * status: new | reviewing | quoted | accepted | in_progress | completed | declined | closed
     * priority: low | normal | high | urgent
     */
    public function up(): void
    {
        Schema::create('project_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('company', 150)->nullable();
            $table->string('company_website')->nullable();
            $table->string('project_title', 200);
            $table->text('description');
            $table->string('budget_range', 50)->nullable();
            $table->string('timeline', 50)->nullable();
            $table->date('preferred_start_date')->nullable();
            $table->string('status', 20)->default('new');
            $table->string('priority', 20)->default('normal');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('quoted_amount', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_requests');
    }
};
