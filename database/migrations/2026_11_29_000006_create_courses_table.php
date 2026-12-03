<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Digital Academy courses and their scheduled batches (cohorts).
     * level: beginner | intermediate | advanced
     * delivery_mode: online | onsite | hybrid
     * batch status: upcoming | open | full | ongoing | completed | cancelled
     */
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 210)->unique();
            $table->string('category', 100)->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->json('curriculum')->nullable();
            $table->json('requirements')->nullable();
            $table->string('level', 20)->default('beginner');
            $table->string('delivery_mode', 20)->default('onsite');
            $table->string('duration', 50)->nullable();
            $table->decimal('fee', 12, 2)->default(0);
            $table->char('currency', 3);
            $table->string('cover_image')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'category', 'sort_order']);
        });

        Schema::create('course_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('schedule')->nullable();
            $table->string('venue')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('status', 20)->default('upcoming');
            $table->timestamps();

            $table->index(['course_id', 'status', 'starts_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_batches');
        Schema::dropIfExists('courses');
    }
};
