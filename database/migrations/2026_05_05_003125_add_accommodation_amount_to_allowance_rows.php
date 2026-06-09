<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_rows', function (Blueprint $table): void {
            $table->decimal('accommodation_amount', 10, 2)->default(0)->after('amount');
            $table->string('travel_time', 16)->nullable()->after('mileage_km');
        });
    }

    public function down(): void
    {
        Schema::table('allowance_rows', function (Blueprint $table): void {
            $table->dropColumn(['accommodation_amount', 'travel_time']);
        });
    }
};
