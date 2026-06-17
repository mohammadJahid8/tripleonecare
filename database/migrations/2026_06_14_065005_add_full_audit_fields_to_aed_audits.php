<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Expand aed_audits to capture the full online AED test form: customer/device
     * snapshot, physical conditions, test completion, photos, and a billing flag.
     */
    public function up(): void
    {
        Schema::table('aed_audits', function (Blueprint $table): void {
            // People
            $table->foreignId('completed_by_user_id')->nullable()->after('auditor_user_id')
                ->constrained('users')->nullOnDelete();

            // Admin
            $table->string('qid_cost_centre_po', 191)->nullable()->after('completed_by_user_id');

            // Device snapshot (captured per test)
            $table->date('manufacture_date')->nullable()->after('qid_cost_centre_po');
            $table->string('mounting', 191)->nullable()->after('manufacture_date');
            $table->string('location_housed', 191)->nullable()->after('mounting');
            $table->string('testing_location', 191)->nullable()->after('location_housed');

            // Physical conditions
            $table->string('device_condition', 32)->nullable()->after('testing_location');
            $table->string('device_storage', 32)->nullable()->after('device_condition');
            $table->string('battery_lot_serial', 191)->nullable()->after('device_storage');
            $table->date('battery_expiry_date')->nullable()->after('battery_lot_serial');
            $table->string('battery_expired_or_expiring', 8)->nullable()->after('battery_expiry_date');
            $table->string('pads_lot_no', 191)->nullable()->after('battery_expired_or_expiring');
            $table->date('pads_expiry_date')->nullable()->after('pads_lot_no');
            $table->string('pads_expired_or_expiring', 8)->nullable()->after('pads_expiry_date');
            $table->string('additional_pads', 8)->nullable()->after('pads_expired_or_expiring');
            $table->string('additional_pads_lot_no', 191)->nullable()->after('additional_pads');
            $table->date('additional_pads_expiry_date')->nullable()->after('additional_pads_lot_no');
            $table->string('additional_pads_expired_or_expiring', 8)->nullable()->after('additional_pads_expiry_date');
            $table->string('monthly_checks', 8)->nullable()->after('additional_pads_expired_or_expiring');
            $table->string('signage', 16)->nullable()->after('monthly_checks');

            // Test completion
            $table->string('overall_test_result', 16)->nullable()->after('signage');
            $table->string('status_indicator', 16)->nullable()->after('overall_test_result');
            $table->string('audible_alerts', 16)->nullable()->after('status_indicator');
            $table->string('aed_kit_complete', 8)->nullable()->after('audible_alerts');
            $table->string('consumables_replaced', 8)->nullable()->after('aed_kit_complete');
            $table->string('next_test_due_label', 16)->nullable()->after('consumables_replaced');
            $table->string('recorded_joules', 64)->nullable()->after('next_test_due_label');

            // Photos
            $table->string('live_camera', 8)->nullable()->after('recorded_joules');
            $table->string('joules_photo')->nullable()->after('live_camera');
            $table->string('battery_photo')->nullable()->after('joules_photo');
            $table->string('pads_photo')->nullable()->after('battery_photo');
            $table->string('aed_front_photo')->nullable()->after('pads_photo');
            $table->string('aed_back_photo')->nullable()->after('aed_front_photo');

            // Billing — null = pending billing (warehouse "AED tested" queue)
            $table->timestamp('billed_at')->nullable()->after('aed_back_photo');
            $table->index('billed_at');
        });
    }

    public function down(): void
    {
        Schema::table('aed_audits', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('completed_by_user_id');
            $table->dropIndex(['billed_at']);
            $table->dropColumn([
                'qid_cost_centre_po',
                'manufacture_date',
                'mounting',
                'location_housed',
                'testing_location',
                'device_condition',
                'device_storage',
                'battery_lot_serial',
                'battery_expiry_date',
                'battery_expired_or_expiring',
                'pads_lot_no',
                'pads_expiry_date',
                'pads_expired_or_expiring',
                'additional_pads',
                'additional_pads_lot_no',
                'additional_pads_expiry_date',
                'additional_pads_expired_or_expiring',
                'monthly_checks',
                'signage',
                'overall_test_result',
                'status_indicator',
                'audible_alerts',
                'aed_kit_complete',
                'consumables_replaced',
                'next_test_due_label',
                'recorded_joules',
                'live_camera',
                'joules_photo',
                'battery_photo',
                'pads_photo',
                'aed_front_photo',
                'aed_back_photo',
                'billed_at',
            ]);
        });
    }
};
