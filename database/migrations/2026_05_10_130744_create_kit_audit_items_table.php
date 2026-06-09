<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kit_audit_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kit_audit_id')->constrained('kit_audits')->cascadeOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('required_qty');
            $table->unsignedInteger('qty_found')->default(0);
            $table->string('action', 64);
            $table->string('photo')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index('kit_audit_id');
            $table->index(['action', 'fulfilled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_audit_items');
    }
};
