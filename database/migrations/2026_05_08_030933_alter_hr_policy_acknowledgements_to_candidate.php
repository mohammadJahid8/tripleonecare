<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        $hasUserId = Schema::hasColumn('hr_policy_acknowledgements', 'user_id');

        // 1. Drop ALL FK constraints referencing user_id. On MySQL we must drop the
        //    named constraint explicitly (looked up from info_schema). On SQLite/Postgres
        //    dropping the column in step 3 removes its FK as part of the table rebuild.
        if ($hasUserId && in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($this->foreignKeysOnColumn('hr_policy_acknowledgements', 'user_id') as $fkName) {
                try {
                    DB::statement("ALTER TABLE `hr_policy_acknowledgements` DROP FOREIGN KEY `{$fkName}`");
                } catch (Throwable) {
                    // already gone
                }
            }
        }

        // 2. Drop the legacy (policy_id, user_id) unique index now that no FK depends on it.
        if ($this->indexExists('hr_policy_acknowledgements', 'hr_policy_user_unique')) {
            try {
                Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                    $table->dropUnique('hr_policy_user_unique');
                });
            } catch (Throwable) {
                // index already gone
            }
        }

        // 3. Drop the user_id column itself.
        if ($hasUserId && Schema::hasColumn('hr_policy_acknowledgements', 'user_id')) {
            try {
                Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                    $table->dropColumn('user_id');
                });
            } catch (Throwable) {
                // leave it; downstream steps will still succeed
            }
        }

        // 4. Add candidate_id if not already present.
        if (! Schema::hasColumn('hr_policy_acknowledgements', 'candidate_id')) {
            Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                $table->foreignId('candidate_id')->after('policy_id')->constrained('hr_candidates')->cascadeOnDelete();
            });
        }

        // 5. Add the new unique on (candidate_id, policy_id) if not already present.
        if (! $this->indexExists('hr_policy_acknowledgements', 'hr_policy_candidate_unique')) {
            Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                $table->unique(['candidate_id', 'policy_id'], 'hr_policy_candidate_unique');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('hr_policy_acknowledgements', 'hr_policy_candidate_unique')) {
            Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                $table->dropUnique('hr_policy_candidate_unique');
            });
        }

        if (Schema::hasColumn('hr_policy_acknowledgements', 'candidate_id')) {
            Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('candidate_id');
            });
        }

        if (! Schema::hasColumn('hr_policy_acknowledgements', 'user_id')) {
            Schema::table('hr_policy_acknowledgements', function (Blueprint $table): void {
                $table->foreignId('user_id')->after('policy_id')->constrained('users')->cascadeOnDelete();
                $table->unique(['policy_id', 'user_id'], 'hr_policy_user_unique');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function foreignKeysOnColumn(string $table, string $column): array
    {
        $database = DB::connection()->getDatabaseName();

        $rows = DB::select(
            'SELECT DISTINCT CONSTRAINT_NAME AS name
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, $table, $column],
        );

        return array_map(fn ($r) => $r->name, $rows);
    }
};
