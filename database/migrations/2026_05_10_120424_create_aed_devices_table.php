<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aed_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_location_id')->constrained('customer_locations')->cascadeOnDelete();
            $table->string('manufacturer');
            $table->string('model');
            $table->string('serial')->unique();
            $table->smallInteger('manufactured_year')->nullable();
            $table->string('tidy_sale_number')->nullable();
            $table->date('purchase_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('region_id');
            $table->index('customer_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aed_devices');
    }
};
