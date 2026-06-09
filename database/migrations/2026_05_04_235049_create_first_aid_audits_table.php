<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('first_aid_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->foreignId('customer_location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $table->foreignId('kit_type_id')->constrained('kit_types');
            $table->foreignId('auditor_id')->constrained('users')->cascadeOnDelete();
            $table->date('audited_at');
            $table->time('time_started')->nullable();
            $table->time('time_finished')->nullable();
            $table->unsignedTinyInteger('audit_frequency_months')->nullable();
            $table->json('items');
            $table->text('notes')->nullable();
            $table->date('next_audit_due')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['contact_id', 'audited_at']);
            $table->index('next_audit_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('first_aid_audits');
    }
};
