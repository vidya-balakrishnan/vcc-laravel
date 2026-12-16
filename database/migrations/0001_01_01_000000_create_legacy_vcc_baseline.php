<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline mirror of the existing VCC portal tables (vcc_portal dump, 2026-12-15):
 * sites, users, manuals_category, manuals.
 *
 * The shared VCC database already contains these tables; it is the source of
 * truth and this migration must NEVER run against it (DB_PROTECTED blocks it).
 * It exists only so disposable databases (tests, local SQLite) have the same
 * structure. Keep it in sync with the real schema; do not add columns here
 * without an approved change to the real database.
 */
return new class extends Migration {
    public function up(): void
    {
 
    }

    public function down(): void
    {
        
    }
};
