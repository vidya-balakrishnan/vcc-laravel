<?php

declare(strict_types=1);

use App\Exceptions\DirectoryUnavailableException;
use App\Infrastructure\ExternalServices\LdapDirectoryAuthenticator;
use Psr\Log\NullLogger;

it('never sends an empty password to the directory (anonymous bind succeeds)', function (): void {
    $directory = new LdapDirectoryAuthenticator(host: 'ldap.invalid', domain: 'EXAMPLE', logger: new NullLogger());

    expect($directory->authenticate('jdoe', ''))->toBeFalse()
        ->and($directory->authenticate('', 'secret'))->toBeFalse();
});

it('reports the directory as unavailable when it is not configured', function (): void {
    (new LdapDirectoryAuthenticator(host: '', domain: '', logger: new NullLogger()))->authenticate('jdoe', 'secret');
})->throws(DirectoryUnavailableException::class, 'LDAP_HOST');

it('reports the directory as unavailable when PHP has no LDAP extension', function (): void {
    (new LdapDirectoryAuthenticator(host: 'ldap.example', domain: 'example.com', logger: new NullLogger(), extensionLoaded: false))
        ->authenticate('jdoe', 'secret');
})->throws(DirectoryUnavailableException::class, 'ext-ldap');

it('binds with the UPN first, then DOMAIN\\user, like Windows does for a DNS domain', function (): void {
    expect(LdapDirectoryAuthenticator::bindNames('jdoe', 'AnswernetNetwork.com'))
        ->toBe(['jdoe@AnswernetNetwork.com', 'AnswernetNetwork.com\\jdoe'])
        ->and(LdapDirectoryAuthenticator::bindNames('jdoe', 'ANSWERNET'))->toBe(['ANSWERNET\\jdoe'])
        ->and(LdapDirectoryAuthenticator::bindNames('jdoe@corp.example', 'AnswernetNetwork.com'))->toBe(['jdoe@corp.example'])
        ->and(LdapDirectoryAuthenticator::bindNames('CORP\\jdoe', 'AnswernetNetwork.com'))->toBe(['CORP\\jdoe'])
        ->and(LdapDirectoryAuthenticator::bindNames('jdoe', ''))->toBe(['jdoe']);
});
