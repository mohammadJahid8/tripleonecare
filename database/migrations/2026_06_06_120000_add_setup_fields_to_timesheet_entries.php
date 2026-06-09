<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timesheet_entries', function (Blueprint $table): void {
            $table->boolean('setup_before')->default(false)->after('break_minutes');
            $table->boolean('set_down_after')->default(false)->after('setup_before');
        });
    }

    public function down(): void
    {
        Schema::table('timesheet_entries', function (Blueprint $table): void {
            $table->dropColumn(['setup_before', 'set_down_after']);
        });
    }
};
