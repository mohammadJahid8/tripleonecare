<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('candidate_id')->constrained('hr_candidates')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_from_candidate')->default(false);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('candidate_id');
        });

        Schema::table('hr_policies', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('candidate_id')->nullable()->after('user_type')->constrained('hr_candidates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('candidate_id');
        });

        Schema::table('hr_policies', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });

        Schema::dropIfExists('hr_messages');
    }
};
