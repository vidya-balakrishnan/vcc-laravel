<?php

declare(strict_types=1);

namespace App\Infrastructure\ExternalServices;

use App\Application\Contracts\ReportingUserProvisioner;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Pentaho user/role sync via the userroledao REST API (replaces Class/Pentaho.cs).
 *
 * Fixes over the .NET version: XML payloads are escaped, failures are logged
 * through PSR-3 instead of the shared `logs` table, and nothing here can break
 * the calling request.
 */
final readonly class PentahoReportingUserProvisioner implements ReportingUserProvisioner
{
    public function __construct(
        private HttpFactory $http,
        private string $baseUrl,
        #[\SensitiveParameter]
        private string $basicAuth,
        private LoggerInterface $logger,
        private int $timeoutSeconds = 10,
    ) {}

    public function provision(string $username, #[\SensitiveParameter] ?string $password, array $roles): void
    {
        $this->attempt("provision {$username}", function () use ($username, $password, $roles): void {
            if (! $this->userExists($username)) {
                $this->createUser($username, $password ?? Str::password(32));
            } elseif ($password !== null) {
                $this->setPassword($username, $password);
            }

            foreach (array_diff($roles, $this->listOf('roles')) as $role) {
                $this->createRole($role);
            }

            $this->syncUserRoles($username, $roles);
        });
    }

    public function availableRoles(): array
    {
        try {
            return $this->listOf('roles');
        } catch (Throwable $e) {
            $this->logger->error('Pentaho role list unavailable: {message}', ['message' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Make the user hold exactly $roles: add the missing ones, remove the rest.
     *
     * @param  list<string>  $roles
     */
    private function syncUserRoles(string $username, array $roles): void
    {
        $current = $this->listOf('userRoles?userName=' . rawurlencode($username), 'roles');
        $user = 'userName=' . rawurlencode($username) . '&roleNames=';

        $remove = array_values(array_diff($current, $roles));
        $add = array_values(array_diff($roles, $current));

        if ($remove !== []) {
            $this->send('PUT', 'removeRoleFromUser?' . $user . $this->roleNames($remove));
        }

        if ($add !== []) {
            $this->send('PUT', 'assignRoleToUser?' . $user . $this->roleNames($add));
        }
    }

    /**
     * @param  list<string>  $roles
     */
    private function roleNames(array $roles): string
    {
        return implode('%09', array_map(rawurlencode(...), $roles));
    }

    public function updatePassword(string $username, #[\SensitiveParameter] string $password): void
    {
        $this->attempt("update password for {$username}", function () use ($username, $password): void {
            $this->userExists($username) ? $this->setPassword($username, $password) : $this->createUser($username, $password);
        });
    }

    public function remove(string $username): void
    {
        $this->attempt("remove {$username}", function () use ($username): void {
            $this->send('PUT', 'deleteUsers?userNames=' . rawurlencode($username));
        });
    }

    private function userExists(string $username): bool
    {
        return in_array($username, $this->listOf('users'), true);
    }

    private function createUser(string $username, #[\SensitiveParameter] string $password): void
    {
        $this->send('PUT', 'createUser', $this->xml('user', ['userName' => $username, 'password' => $password]));
    }

    private function setPassword(string $username, #[\SensitiveParameter] string $password): void
    {
        $this->send('PUT', 'updatePassword', $this->xml('user', ['userName' => $username, 'password' => $password]));
    }

    private function createRole(string $role): void
    {
        $this->send('PUT', 'createRole?roleName=' . rawurlencode($role));

        $assignment = '<systemRolesMap><assignments><roleName>' . $this->escape($role) . '</roleName>'
            . '<logicalRoles>org.pentaho.repository.read</logicalRoles>'
            . '<logicalRoles>org.pentaho.repository.create</logicalRoles></assignments></systemRolesMap>';

        $this->send('PUT', 'roleAssignments', $assignment);
        $this->logger->info('Pentaho role created: {role}', ['role' => $role]);
    }

    /**
     * @return list<string>
     */
    private function listOf(string $path, ?string $key = null): array
    {
        $items = $this->send('GET', $path)->json($key ?? $path, []);

        $items = is_array($items) ? $items : [$items];

        return array_values(array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $items));
    }

    private function send(string $method, string $path, ?string $xml = null): Response
    {
        $request = $this->request();

        if ($xml !== null) {
            $request = $request->withBody($xml, 'application/xml');
        }

        return $request->send($method, $path)->throw();
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->baseUrl(rtrim($this->baseUrl, '/') . '/pentaho/api/userroledao/')
            ->withHeaders(['Authorization' => "Basic {$this->basicAuth}"])
            ->acceptJson()
            ->timeout($this->timeoutSeconds);
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function xml(string $root, array $fields): string
    {
        $body = '';

        foreach ($fields as $name => $value) {
            $body .= "<{$name}>{$this->escape($value)}</{$name}>";
        }

        return "<{$root}>{$body}</{$root}>";
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  callable(): void  $callback
     */
    private function attempt(string $operation, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            $this->logger->error('Pentaho sync failed to {operation}: {message}', ['operation' => $operation, 'message' => $e->getMessage()]);
        }
    }
}
