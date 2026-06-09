<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_locations', function (Blueprint $table): void {
            $table->dropForeign(['contact_id']);
            $table->foreignId('contact_id')->nullable()->change();
            $table->foreign('contact_id')
                ->references('id')
                ->on('contacts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_locations', function (Blueprint $table): void {
            $table->dropForeign(['contact_id']);
            $table->foreignId('contact_id')->nullable(false)->change();
            $table->foreign('contact_id')
                ->references('id')
                ->on('contacts')
                ->cascadeOnDelete();
        });
    }
};
