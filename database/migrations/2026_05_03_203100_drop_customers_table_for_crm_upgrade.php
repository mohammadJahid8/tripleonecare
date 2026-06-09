<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('customers');
    }

    public function down(): void
    {
        // Sprint 3 v1 superseded by CRM upgrade; no rollback target.
    }
};
