<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Users\SystemPermission;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for a disposable local database ONLY.
 * The shared VCC database is protected (DB_PROTECTED) and is never seeded.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {

    }
}
