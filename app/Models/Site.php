<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A call-center site in the legacy `sites` table.
 *
 * @property int $id
 * @property string|null $siteNum
 * @property string|null $siteName
 * @property string|null $savccReplicationDatabase
 * @property string|null $oaServer
 * @property string|null $oaDatabase
 * @property string|null $oaUser
 * @property string|null $oaPass
 */
#[Hidden(['xcallyPass', 'oaPass'])]
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    public $timestamps = false;

    /** Sites are maintained by the Sites module; nothing is mass assignable yet. */
    protected $guarded = ['*'];

    public function label(): string
    {
        return trim("{$this->siteNum} - {$this->siteName}", ' -');
    }
}
