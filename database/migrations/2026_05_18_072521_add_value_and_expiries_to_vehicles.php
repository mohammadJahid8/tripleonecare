<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('value', 12, 2)->nullable()->after('vin');
            $table->date('rego_expiry')->nullable()->after('value');
            $table->date('wof_expiry')->nullable()->after('rego_expiry');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['value', 'rego_expiry', 'wof_expiry']);
        });
    }
};
