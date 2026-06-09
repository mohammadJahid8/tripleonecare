<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kit_instances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kit_type_id')->constrained('kit_types')->cascadeOnDelete();
            $table->foreignId('customer_location_id')->constrained('customer_locations')->cascadeOnDelete();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('serial')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kit_type_id', 'customer_location_id']);
            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_instances');
    }
};
