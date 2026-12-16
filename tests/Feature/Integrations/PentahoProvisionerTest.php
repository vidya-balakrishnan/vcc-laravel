<?php

declare(strict_types=1);

use App\Infrastructure\ExternalServices\PentahoReportingUserProvisioner;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Psr\Log\NullLogger;

function pentaho(): PentahoReportingUserProvisioner
{
    return new PentahoReportingUserProvisioner(
        http: app(Illuminate\Http\Client\Factory::class),
        baseUrl: 'https://pentaho.test/',
        basicAuth: 'dXNlcjpwYXNz',
        logger: new NullLogger(),
    );
}

beforeEach(function (): void {
    Http::preventStrayRequests();
});

it('creates a missing user, creates missing roles and assigns them', function (): void {
    Http::fake([
        'pentaho.test/pentaho/api/userroledao/users' => Http::response(['users' => ['someone']]),
        'pentaho.test/pentaho/api/userroledao/roles' => Http::response(['roles' => ['Answernet Default']]),
        '*' => Http::response(),
    ]);

    pentaho()->provision('a&b', 'p<ss>', ['Answernet Default', '062 - Atlanta']);

    Http::assertSent(fn(Request $r): bool => $r->method() === 'PUT'
        && str_ends_with($r->url(), '/createUser')
        && $r->body() === '<user><userName>a&amp;b</userName><password>p&lt;ss&gt;</password></user>'
        && $r->header('Authorization')[0] === 'Basic dXNlcjpwYXNz');
    Http::assertSent(fn(Request $r): bool => str_contains($r->url(), '/createRole?roleName=062%20-%20Atlanta'));
    Http::assertNotSent(fn(Request $r): bool => str_contains($r->url(), 'createRole?roleName=Answernet'));
    Http::assertSent(fn(Request $r): bool => str_contains($r->url(), '/assignRoleToUser?userName=a%26b&roleNames=Answernet%20Default%09062%20-%20Atlanta'));
});

it('updates the password of an existing user only when one is given', function (): void {
    Http::fake([
        '*/users' => Http::response(['users' => ['jdoe']]),
        '*/roles' => Http::response(['roles' => ['Answernet Default']]),
        '*' => Http::response(),
    ]);

    pentaho()->provision('jdoe', null, ['Answernet Default']);
    Http::assertNotSent(fn(Request $r): bool => str_contains($r->url(), 'updatePassword') || str_contains($r->url(), 'createUser'));

    pentaho()->updatePassword('jdoe', 'New#Pass1');
    Http::assertSent(fn(Request $r): bool => str_ends_with($r->url(), '/updatePassword')
        && $r->body() === '<user><userName>jdoe</userName><password>New#Pass1</password></user>');
});

it('removes users', function (): void {
    Http::fake(['*' => Http::response()]);

    pentaho()->remove('jdoe');

    Http::assertSent(fn(Request $r): bool => $r->method() === 'PUT' && str_contains($r->url(), '/deleteUsers?userNames=jdoe'));
});

it('never throws when reporting is unavailable', function (): void {
    Http::fake(['*' => Http::response('down', 503)]);

    pentaho()->provision('jdoe', 'x', ['Answernet Default']);
    pentaho()->updatePassword('jdoe', 'x');
    pentaho()->remove('jdoe');

    expect(true)->toBeTrue();
});

it('is only used when sync is enabled', function (): void {
    expect(app(App\Application\Contracts\ReportingUserProvisioner::class))->not->toBeInstanceOf(PentahoReportingUserProvisioner::class);
});
