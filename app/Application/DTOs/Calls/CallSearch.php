<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use App\Domain\Calls\TimeWindow;
use App\Models\Site;

/**
 * One page of the call log. Times are wall-clock times in the site's own zone.
 */
final readonly class CallSearch
{
    /**
     * @param  list<string>|null  $accounts  null = every account at the site
     * @param  list<string>  $surveyDids
     */
    public function __construct(
        public Site $site,
        public ?array $accounts,
        public ?string $text = null,
        public ?TimeWindow $window = null,
        public int $page = 1,
        public int $perPage = 25,
        public array $surveyDids = [],
        public int $recentDays = 30,
    ) {}

    public function offset(): int
    {
        return max(0, $this->page - 1) * $this->perPage;
    }
}
