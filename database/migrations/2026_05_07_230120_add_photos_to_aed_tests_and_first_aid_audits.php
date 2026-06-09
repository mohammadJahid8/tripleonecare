<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aed_tests', function (Blueprint $table): void {
            $table->json('photos')->nullable()->after('items');
        });
        Schema::table('first_aid_audits', function (Blueprint $table): void {
            $table->json('photos')->nullable()->after('items');
        });
        Schema::table('vehicle_checksheets', function (Blueprint $table): void {
            $table->json('photos')->nullable()->after('items');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_checksheets', function (Blueprint $table): void {
            $table->dropColumn('photos');
        });
        Schema::table('first_aid_audits', function (Blueprint $table): void {
            $table->dropColumn('photos');
        });
        Schema::table('aed_tests', function (Blueprint $table): void {
            $table->dropColumn('photos');
        });
    }
};
