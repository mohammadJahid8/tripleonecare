<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('allowance_id')->constrained('allowances')->cascadeOnDelete();
            $table->foreignId('allowance_type_id')->constrained('allowance_types');
            $table->date('row_date');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('start_address')->nullable();
            $table->string('end_address')->nullable();
            $table->decimal('mileage_km', 8, 1)->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('total_minutes')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['allowance_id', 'row_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_rows');
    }
};
