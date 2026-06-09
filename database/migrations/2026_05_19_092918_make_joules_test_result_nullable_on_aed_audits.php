<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aed_audits', function (Blueprint $table): void {
            $table->string('joules_test_result', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('aed_audits', function (Blueprint $table): void {
            $table->string('joules_test_result', 64)->nullable(false)->change();
        });
    }
};
