<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aed_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('aed_device_id')->constrained('aed_devices')->cascadeOnDelete();
            $table->foreignId('auditor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('audit_date');
            $table->date('next_audit_date');
            $table->string('joules_test_result', 64);
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['aed_device_id', 'audit_date']);
            $table->index('next_audit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aed_audits');
    }
};
