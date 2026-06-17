<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quantity the warehouse must send for this item (the paper sheet's "TB —
     * to be replaced by the TOC office"). When > 0 the item flows to the
     * warehouse replacement queue. The existing qty_found column is reused as
     * the auditor's on-site "Restocked" amount.
     */
    public function up(): void
    {
        Schema::table('kit_audit_items', function (Blueprint $table): void {
            $table->unsignedInteger('warehouse_qty')->default(0)->after('qty_found');
        });
    }

    public function down(): void
    {
        Schema::table('kit_audit_items', function (Blueprint $table): void {
            $table->dropColumn('warehouse_qty');
        });
    }
};
