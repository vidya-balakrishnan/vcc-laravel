<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeDirectory;
use Tests\Support\FakeReportingProvisioner;
use Tests\Support\FakeSiteAccounts;

abstract class TestCase extends BaseTestCase
{
    protected FakeDirectory $directory;

    protected FakeReportingProvisioner $reporting;

    protected FakeSiteAccounts $siteAccounts;
}
