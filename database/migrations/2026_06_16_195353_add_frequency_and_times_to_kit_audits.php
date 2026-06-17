<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit frequency (3/4/6/12 months — drives the next audit date) and the
     * start/finish time of the audit, matching the paper FAK audit sheet.
     */
    public function up(): void
    {
        Schema::table('kit_audits', function (Blueprint $table): void {
            $table->unsignedSmallInteger('audit_frequency_months')->nullable()->after('next_audit_date');
            $table->time('time_start')->nullable()->after('audit_frequency_months');
            $table->time('time_finish')->nullable()->after('time_start');
        });
    }

    public function down(): void
    {
        Schema::table('kit_audits', function (Blueprint $table): void {
            $table->dropColumn(['audit_frequency_months', 'time_start', 'time_finish']);
        });
    }
};
