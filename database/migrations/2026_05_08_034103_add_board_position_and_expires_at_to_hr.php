<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_candidates', function (Blueprint $table): void {
            $table->unsignedInteger('board_position')->default(0)->after('stage')->index();
        });

        Schema::table('hr_candidate_documents', function (Blueprint $table): void {
            $table->date('expires_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('hr_candidate_documents', function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
        Schema::table('hr_candidates', function (Blueprint $table): void {
            $table->dropIndex(['board_position']);
            $table->dropColumn('board_position');
        });
    }
};
