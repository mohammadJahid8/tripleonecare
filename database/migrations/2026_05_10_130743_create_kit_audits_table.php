<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kit_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kit_instance_id')->constrained('kit_instances')->cascadeOnDelete();
            $table->foreignId('auditor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('audit_date');
            $table->date('next_audit_date');
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kit_instance_id', 'audit_date']);
            $table->index('next_audit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_audits');
    }
};
