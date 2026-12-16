<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A phone number that runs a post-call survey (legacy `survey_dids`); transfers to it show as "Survey transfer".
 *
 * @property int $anID
 * @property string|null $siteNum
 * @property string|null $did
 */
#[Fillable(['siteNum', 'siteName', 'Account', 'did'])]
class SurveyDid extends Model
{
    public $timestamps = false;

    protected $table = 'survey_dids';

    protected $primaryKey = 'anID';
}
