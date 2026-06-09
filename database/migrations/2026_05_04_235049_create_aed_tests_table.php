<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aed_tests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->foreignId('customer_location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $table->foreignId('tested_by')->constrained('users')->cascadeOnDelete();
            $table->date('tested_at');
            $table->string('aed_serial', 64)->nullable();
            $table->string('result', 32);
            $table->json('items');
            $table->text('notes')->nullable();
            $table->date('next_test_due')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['contact_id', 'tested_at']);
            $table->index('next_test_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aed_tests');
    }
};
