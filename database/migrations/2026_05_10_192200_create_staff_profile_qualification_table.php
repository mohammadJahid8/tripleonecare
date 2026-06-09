<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profile_qualification', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qualification_id')->constrained()->cascadeOnDelete();
            $table->date('awarded_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('evidence_file')->nullable();
            $table->timestamps();

            $table->unique(['staff_profile_id', 'qualification_id'], 'spq_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profile_qualification');
    }
};
