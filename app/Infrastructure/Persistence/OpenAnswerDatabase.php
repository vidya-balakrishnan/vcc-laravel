<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Infrastructure\Security\LegacyCipher;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;

/**
 * A site's own OpenAnswer database, connected at runtime from its `sites` row
 * (the .NET dbTemp template with the decrypted oaPass).
 */
final readonly class OpenAnswerDatabase
{
    public function __construct(
        private DatabaseManager $db,
        private LegacyCipher $cipher,
    ) {}

    public function for(Site $site): ConnectionInterface
    {
        $name = "oa_site_{$site->id}";

        // One connection per site per request; connectUsing() refuses a second one with the same name.
        if (array_key_exists($name, $this->db->getConnections())) {
            return $this->db->connection($name);
        }

        return $this->db->connectUsing($name, [
            ...config()->array('database.connections.oa'),
            'host' => (string) $site->oaServer,
            'database' => (string) $site->oaDatabase,
            'username' => (string) $site->oaUser,
            'password' => $this->cipher->decrypt((string) $site->oaPass),
        ]);
    }
}
