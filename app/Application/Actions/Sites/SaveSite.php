<?php

declare(strict_types=1);

namespace App\Application\Actions\Sites;

use App\Application\Contracts\SecretCipher;
use App\Application\DTOs\SiteData;
use App\Jobs\SyncReportingRoles;
use App\Models\Site;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates or updates a site. Database passwords are stored with the legacy cipher so the
 * .NET portal can still use them; a blank password on edit keeps the stored one
 * (the .NET form re-encrypted whatever was posted, wiping it when left empty).
 */
final readonly class SaveSite
{
    public function __construct(
        private ConnectionInterface $db,
        private SecretCipher $cipher,
    ) {}

    public function handle(SiteData $data, ?Site $site = null): Site
    {
        $site ??= new Site(['status' => true]);

        $this->db->transaction(function () use ($site, $data): void {
            $site->fill($data->attributes);

            if ($data->xcallyPassword !== null) {
                $site->xcallyPass = $this->cipher->encrypt($data->xcallyPassword);
            }

            if ($data->oaPassword !== null) {
                $site->oaPass = $this->cipher->encrypt($data->oaPassword);
            }

            $site->save();
        });

        SyncReportingRoles::dispatch($site->id)->afterResponse();

        return $site;
    }
}
