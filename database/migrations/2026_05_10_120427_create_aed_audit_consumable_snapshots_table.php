<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aed_audit_consumable_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('aed_audit_id')->constrained('aed_audits')->cascadeOnDelete();
            $table->foreignId('aed_consumable_id')->constrained('aed_consumables')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['aed_audit_id', 'aed_consumable_id'], 'aed_audit_consumable_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aed_audit_consumable_snapshots');
    }
};
