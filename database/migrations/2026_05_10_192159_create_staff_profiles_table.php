<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();

            // Either-or relationship — one canonical profile follows a person
            // from candidate to user; at promotion time the FK swaps.
            $table->foreignId('candidate_id')->nullable()->constrained('hr_candidates')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->string('full_name');
            $table->string('personal_email')->nullable();
            $table->string('work_email')->nullable();
            $table->string('mobile_number')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_number')->nullable();
            $table->text('home_address')->nullable();
            $table->boolean('willing_to_travel')->default(false);
            $table->string('airpoints_number')->nullable();
            $table->string('qantas_number')->nullable();
            $table->string('employment_contract_type', 16)->nullable();

            // Compliance booleans-as-timestamps (null = no, populated = date achieved)
            $table->timestamp('unit_standard_4098_achieved_at')->nullable();
            $table->timestamp('police_vetted_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id']);
            $table->index(['candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
