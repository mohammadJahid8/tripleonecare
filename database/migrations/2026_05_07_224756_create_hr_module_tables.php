<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_candidate_positions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hr_candidate_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hr_candidate_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hr_onboarding_steps', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('category');
            $table->string('applies_to')->default('all');
            $table->string('responsible_role')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('category');
            $table->index('applies_to');
        });

        Schema::create('hr_candidates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('location')->nullable();
            $table->foreignId('candidate_type_id')->nullable()->constrained('hr_candidate_types')->nullOnDelete();
            $table->foreignId('candidate_position_id')->nullable()->constrained('hr_candidate_positions')->nullOnDelete();
            $table->foreignId('candidate_source_id')->nullable()->constrained('hr_candidate_sources')->nullOnDelete();
            $table->string('stage')->default('received_cv');
            $table->decimal('rating', 3, 1)->nullable();
            $table->string('salary_expectation')->nullable();
            $table->string('experience')->nullable();
            $table->json('tags')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('stage');
        });

        Schema::create('hr_candidate_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('candidate_id')->constrained('hr_candidates')->cascadeOnDelete();
            $table->string('type');
            $table->string('category')->nullable();
            $table->string('name');
            $table->string('file_path');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'type']);
        });

        Schema::create('hr_candidate_onboarding_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('candidate_id')->constrained('hr_candidates')->cascadeOnDelete();
            $table->foreignId('onboarding_step_id')->constrained('hr_onboarding_steps')->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'onboarding_step_id'], 'hr_candidate_step_unique');
        });

        Schema::create('hr_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('version', 32)->nullable();
            $table->string('file_path')->nullable();
            $table->text('summary')->nullable();
            $table->boolean('requires_acknowledgement')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hr_policy_acknowledgements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_id')->constrained('hr_policies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();

            $table->unique(['policy_id', 'user_id'], 'hr_policy_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_policy_acknowledgements');
        Schema::dropIfExists('hr_policies');
        Schema::dropIfExists('hr_candidate_onboarding_progress');
        Schema::dropIfExists('hr_candidate_documents');
        Schema::dropIfExists('hr_candidates');
        Schema::dropIfExists('hr_onboarding_steps');
        Schema::dropIfExists('hr_candidate_types');
        Schema::dropIfExists('hr_candidate_sources');
        Schema::dropIfExists('hr_candidate_positions');
    }
};
