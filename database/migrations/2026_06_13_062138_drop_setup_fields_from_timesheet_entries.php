<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The setup-before / set-down-after toggles were removed from the timesheet
     * form. Setup time is now captured as its own "Setup Time" costed-to category,
     * so these per-entry boolean columns are no longer used.
     */
    public function up(): void
    {
        Schema::table('timesheet_entries', function (Blueprint $table): void {
            if (Schema::hasColumn('timesheet_entries', 'setup_before')) {
                $table->dropColumn('setup_before');
            }

            if (Schema::hasColumn('timesheet_entries', 'set_down_after')) {
                $table->dropColumn('set_down_after');
            }
        });
    }

    public function down(): void
    {
        Schema::table('timesheet_entries', function (Blueprint $table): void {
            $table->boolean('setup_before')->default(false)->after('break_minutes');
            $table->boolean('set_down_after')->default(false)->after('setup_before');
        });
    }
};
