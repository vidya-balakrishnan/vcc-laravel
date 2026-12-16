<?php

declare(strict_types=1);

use App\Application\Contracts\CallScripts;
use App\Application\Contracts\DirectoryAuthenticator;
use App\Application\Contracts\ReportingUserProvisioner;
use App\Application\Contracts\SiteAccountDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeCallScripts;
use Tests\Support\FakeDirectory;
use Tests\Support\FakeReportingProvisioner;
use Tests\Support\FakeSiteAccounts;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the full Laravel application and run against a fresh
| in-memory SQLite database (see phpunit.xml). Unit tests stay framework-free
| so they remain fast; Architecture tests inspect the codebase statically.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        $this->withoutVite();

        // Production keeps id 1 for the protected root account; start test ids well above it.
        DB::statement("INSERT INTO sqlite_sequence (name, seq) VALUES ('users', 100)");

        // External systems are always faked in feature tests.
        $this->directory = new FakeDirectory();
        $this->reporting = new FakeReportingProvisioner();
        $this->app->instance(DirectoryAuthenticator::class, $this->directory);
        $this->app->instance(ReportingUserProvisioner::class, $this->reporting);
        $this->siteAccounts = new FakeSiteAccounts();
        $this->app->instance(SiteAccountDirectory::class, $this->siteAccounts);
        $this->scripts = new FakeCallScripts();
        $this->app->instance(CallScripts::class, $this->scripts);
    })
    ->in('Feature');
