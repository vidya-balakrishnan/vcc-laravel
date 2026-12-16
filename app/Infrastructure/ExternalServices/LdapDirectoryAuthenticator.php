<?php

declare(strict_types=1);

namespace App\Infrastructure\ExternalServices;

use App\Application\Contracts\DirectoryAuthenticator;
use App\Exceptions\DirectoryUnavailableException;
use Psr\Log\LoggerInterface;

/**
 * Authenticates against Active Directory with a simple bind, replacing the
 * .NET portal's AuthenticateUser() (DirectoryEntry with DOMAIN\user).
 */
final readonly class LdapDirectoryAuthenticator implements DirectoryAuthenticator
{
    /** ldap_errno() values meaning "the server could not be reached". */
    private const array UNREACHABLE = [-1, 81, 85, 91];

    private bool $extensionLoaded;

    public function __construct(
        private string $host,
        private string $domain,
        private LoggerInterface $logger,
        private int $timeoutSeconds = 5,
        ?bool $extensionLoaded = null,
    ) {
        $this->extensionLoaded = $extensionLoaded ?? extension_loaded('ldap');
    }

    /**
     * @throws DirectoryUnavailableException
     */
    public function authenticate(string $username, #[\SensitiveParameter] string $password): bool
    {
        // An empty password performs an unauthenticated bind, which most directories accept.
        if (trim($username) === '' || $password === '') {
            return false;
        }

        if ($this->host === '') {
            throw $this->unavailable('LDAP_HOST is not configured.');
        }

        if (! $this->extensionLoaded) {
            throw $this->unavailable('The PHP ext-ldap extension is not enabled (add extension=ldap to php.ini).');
        }

        $connection = ldap_connect($this->uri());

        if ($connection === false) {
            throw $this->unavailable("Invalid LDAP host [{$this->host}].");
        }

        ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, $this->timeoutSeconds);

        try {
            foreach (self::bindNames($username, $this->domain) as $bindName) {
                if (@ldap_bind($connection, $bindName, $password)) {
                    return true;
                }

                $code = ldap_errno($connection);

                if (in_array($code, self::UNREACHABLE, true)) {
                    throw $this->unavailable("Cannot reach {$this->host}: " . ldap_err2str($code));
                }

                ldap_get_option($connection, LDAP_OPT_DIAGNOSTIC_MESSAGE, $diagnostic);
                $this->logger->info('Directory bind rejected for {bind}: {error} {diagnostic}', [
                    'bind' => $bindName,
                    'error' => ldap_err2str($code),
                    'diagnostic' => is_string($diagnostic) ? $diagnostic : '',
                ]);
            }

            return false;
        } finally {
            ldap_unbind($connection);
        }
    }

    /**
     * Logon names to try. AD simple binds accept a UPN (user@dns.domain) or
     * NETBIOS\user; .NET's DirectoryEntry hid that difference by negotiating.
     *
     * @return list<string>
     */
    public static function bindNames(string $username, string $domain): array
    {
        $username = trim($username);

        if (str_contains($username, '@') || str_contains($username, '\\') || $domain === '') {
            return [$username];
        }

        if (str_contains($domain, '.')) {
            return ["{$username}@{$domain}", "{$domain}\\{$username}"];
        }

        return ["{$domain}\\{$username}"];
    }

    private function uri(): string
    {
        return str_contains($this->host, '://') ? $this->host : "ldap://{$this->host}";
    }

    private function unavailable(string $reason): DirectoryUnavailableException
    {
        $this->logger->warning('Directory login unavailable: {reason}', ['reason' => $reason]);

        return new DirectoryUnavailableException($reason);
    }
}
