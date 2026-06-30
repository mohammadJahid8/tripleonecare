<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Payroll fields set by admin/management/accounts (hidden from employees):
     * the pay group (fortnightly/monthly) and the employee's payroll code.
     */
    public function up(): void
    {
        Schema::table('timesheets', function (Blueprint $table): void {
            $table->string('pay_group')->nullable()->after('user_id');
            $table->string('employee_code')->nullable()->after('pay_group');
        });
    }

    public function down(): void
    {
        Schema::table('timesheets', function (Blueprint $table): void {
            $table->dropColumn(['pay_group', 'employee_code']);
        });
    }
};
