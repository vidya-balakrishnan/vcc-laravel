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
        $atlanta = Site::factory()->create(['siteNum' => '062', 'siteName' => 'Atlanta']);
        Site::factory()->create(['siteNum' => '099', 'siteName' => 'Corporate']);

        User::factory()->systemAdmin()->create([
            'id' => User::ROOT_ID,
            'username' => 'root',
            'fname' => 'Root',
            'lname' => 'Account',
            'site' => $atlanta->id,
        ]);

        User::factory()->systemAdmin()->withPermissions(...SystemPermission::cases())->create([
            'username' => 'admin',
            'password' => Hash::make('password'),
            'fname' => 'Demo',
            'lname' => 'Administrator',
            'email' => 'admin@example.com',
            'site' => $atlanta->id,
        ]);

        User::factory()->systemAdmin()->count(12)->create(['site' => $atlanta->id]);
        User::factory()->systemAdmin()->ldap()->count(6)->create(['site' => $atlanta->id]);
        User::factory()->count(5)->create(['site' => $atlanta->id]);

        $corporate = Site::query()->where('siteNum', '099')->firstOrFail();
        User::factory()->siteAdmin()->count(6)->create(['site' => $atlanta->id]);
        User::factory()->siteAdmin()->ldap()->count(3)->create(['site' => $corporate->id]);

        foreach (['DDH3170', 'ZZ1'] as $index => $account) {
            User::factory()->create([
                'site' => $atlanta->id,
                'multiSite' => true,
                'siteList' => "{$atlanta->id},{$corporate->id}",
                'account' => "{$account},CORP-{$index}",
                'callLogs' => true,
                'recordings' => true,
                'onCall' => true,
            ]);
        }
    }
}
