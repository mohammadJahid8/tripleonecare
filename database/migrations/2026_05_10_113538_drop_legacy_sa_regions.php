<?php

use App\Models\Region;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $saNames = [
            'Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal',
            'Limpopo', 'Mpumalanga', 'North West', 'Northern Cape', 'Western Cape',
        ];

        $saIds = Region::whereIn('name', $saNames)->pluck('id')->all();

        if (empty($saIds)) {
            return;
        }

        // Null any FK references before deleting (all FKs are nullOnDelete, so this is belt-and-braces).
        DB::table('users')->whereIn('region_id', $saIds)->update(['region_id' => null]);
        DB::table('schedules')->whereIn('region_id', $saIds)->update(['region_id' => null]);
        DB::table('customer_locations')->whereIn('region_id', $saIds)->update(['region_id' => null]);

        Region::whereIn('id', $saIds)->delete();
    }

    public function down(): void
    {
        // Not reversible.
    }
};
