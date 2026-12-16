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
        return $this->db->connectUsing("oa_site_{$site->id}", [
            ...config()->array('database.connections.oa'),
            'host' => (string) $site->oaServer,
            'database' => (string) $site->oaDatabase,
            'username' => (string) $site->oaUser,
            'password' => $this->cipher->decrypt((string) $site->oaPass),
        ]);
    }
}
