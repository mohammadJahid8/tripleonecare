<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aed_consumables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('aed_device_id')->constrained('aed_devices')->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('serial')->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('tidy_sale_number')->nullable();
            $table->date('expiry_date');
            $table->timestamp('replaced_at')->nullable();
            $table->timestamps();

            $table->index(['aed_device_id', 'kind', 'replaced_at']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aed_consumables');
    }
};
