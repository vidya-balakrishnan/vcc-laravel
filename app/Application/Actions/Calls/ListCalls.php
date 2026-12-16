<?php

declare(strict_types=1);

namespace App\Application\Actions\Calls;

use App\Application\Contracts\CallLog;
use App\Application\Contracts\CallScripts;
use App\Application\DTOs\Calls\CallFilters;
use App\Application\DTOs\Calls\CallList;
use App\Application\DTOs\Calls\CallRecord;
use App\Application\DTOs\Calls\CallScope;
use App\Application\DTOs\Calls\CallSearch;
use App\Application\DTOs\ClientAccount;
use App\Domain\Calls\CallSearchTerm;
use App\Domain\Calls\CallTimeZones;
use App\Domain\Calls\TimeWindow;
use App\Exceptions\CallLogUnavailableException;
use App\Models\CallComment;
use App\Models\Site;
use App\Models\SurveyDid;
use DateTimeImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * The Calls page (.NET CallsController.loadCalls / loadCallCount).
 *
 * Calls are stored in the site's time zone and shown (and filtered) in the zone picked on
 * the page. One OpenAnswer account is stored in Central time but shown in Eastern when the
 * page uses the site's own zone (.NET EasternAccountId).
 */
final readonly class ListCalls
{
    private const string CENTRAL = 'America/Chicago';

    private const string EASTERN = 'America/New_York';

    public function __construct(
        private CallLog $calls,
        private CallScripts $scripts,
        private Cache $cache,
    ) {}

    /**
     * @throws CallLogUnavailableException
     */
    public function handle(CallScope $scope, CallFilters $filters): CallList
    {
        $site = $scope->site;
        $siteZone = (string) $site->tz;
        $zones = $this->timeZones($site);
        $displayZone = $this->displayZone($filters->timeZone, $zones, $siteZone);
        $sameZone = CallTimeZones::same($siteZone, $displayZone);
        $eastern = $sameZone ? $this->easternAccount($site) : null;

        $accounts = $this->accounts($scope, $filters->account);
        $term = CallSearchTerm::parse($filters->search);
        $window = $term->window ?? $this->range($filters->from, $filters->to);

        if ($window !== null) {
            $window = match (true) {
                ! $sameZone => $window->shift($displayZone, $siteZone),
                $eastern !== null && $accounts === [$eastern->number] => $window->shift(self::EASTERN, self::CENTRAL),
                default => $window,
            };
        }

        $page = $this->calls->search(new CallSearch(
            site: $site,
            accounts: $accounts,
            text: $term->text,
            window: $window,
            page: $filters->page,
            perPage: $filters->perPage,
            surveyDids: $this->surveyDids($site),
            recentDays: config()->integer('vcc.calls.recent_days', 30),
        ));

        $calls = array_map(function (CallRecord $call) use ($sameZone, $siteZone, $displayZone, $eastern): CallRecord {
            [$from, $to] = match (true) {
                ! $sameZone => [$siteZone, $displayZone],
                $eastern !== null && strcasecmp($call->accountName, $eastern->name) === 0 => [self::CENTRAL, self::EASTERN],
                default => [null, null],
            };

            return $from === null ? $call : $call->shifted(static fn(DateTimeImmutable $time): DateTimeImmutable => CallTimeZones::convert($time->format('Y-m-d H:i:s'), $from, $to));
        }, $page->calls);

        return new CallList(
            calls: $calls,
            total: $page->total,
            page: $filters->page,
            perPage: $filters->perPage,
            timeZone: $displayZone,
            timeZones: $zones,
            commented: $this->commented($site, $calls),
            scripted: $this->scripts->withData(array_values(array_filter(array_map(static fn(CallRecord $call): ?string => $call->callId, $calls)))),
        );
    }

    /**
     * Admins may narrow to any account; clients only to one of their own, and see all of theirs by default.
     *
     * @return list<string>|null
     */
    private function accounts(CallScope $scope, ?string $selected): ?array
    {
        $selected = trim((string) $selected);

        if ($scope->accounts === null) {
            return $selected === '' ? null : [$selected];
        }

        return in_array($selected, $scope->accounts, true) ? [$selected] : $scope->accounts;
    }

    private function range(?string $from, ?string $to): ?TimeWindow
    {
        $start = self::moment($from);

        if ($start === null) {
            return null;
        }

        // Only a start: the rest of that day (.NET loadCalls).
        $end = self::moment($to) ?? $start->setTime(23, 59, 59);

        return $end < $start ? null : new TimeWindow($start, $end);
    }

    private static function moment(?string $value): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', trim((string) $value));

        return $parsed === false ? null : $parsed;
    }

    /**
     * Zones offered on the page: every zone used by a site, east to west (.NET Globals.siteTimeZoneList).
     *
     * @return list<string>
     */
    private function timeZones(Site $site): array
    {
        $zones = Site::query()->whereNotNull('tz')->where('tz', '!=', '')->distinct()->pluck('tz')->all();

        return array_values(array_filter(
            CallTimeZones::sort([(string) $site->tz, ...$zones]),
            static fn(string $zone): bool => CallTimeZones::zone($zone) !== null,
        ));
    }

    /**
     * @param  list<string>  $zones
     */
    private function displayZone(?string $requested, array $zones, string $siteZone): string
    {
        foreach ($zones as $zone) {
            if (strcasecmp($zone, trim((string) $requested)) === 0) {
                return $zone;
            }
        }

        return $siteZone;
    }

    private function easternAccount(Site $site): ?ClientAccount
    {
        $id = config()->integer('vcc.calls.eastern_account_id', 0);

        if ($id <= 0 || (string) $site->oaReplicationDatabase === '') {
            return null;
        }

        // A failure here means the replication server is down; let it end the page now
        // rather than waiting for it again on the call list.
        $account = $this->cache->remember("vcc:oa-account:{$site->id}:{$id}", 3600, fn(): array => [$this->calls->openAnswerAccount($site, $id)]);

        return $account[0] instanceof ClientAccount && $account[0]->name !== '' ? $account[0] : null;
    }

    /**
     * @return list<string>
     */
    private function surveyDids(Site $site): array
    {
        $dids = [];

        foreach (SurveyDid::query()->where('siteNum', $site->siteNum)->whereNotNull('did')->pluck('did') as $did) {
            if (is_scalar($did) && trim((string) $did) !== '') {
                $dids[] = trim((string) $did);
            }
        }

        return $dids;
    }

    /**
     * @param  list<CallRecord>  $calls
     *
     * @return array<string, true>
     */
    private function commented(Site $site, array $calls): array
    {
        $ids = array_values(array_filter(array_map(static fn(CallRecord $call): ?string => $call->callId, $calls)));

        if ($ids === []) {
            return [];
        }

        $commented = [];

        foreach (CallComment::query()->where('site', $site->id)->whereIn('vcc_unique_id', $ids)->where('comment', '!=', '')->pluck('vcc_unique_id') as $id) {
            if (is_scalar($id)) {
                $commented[(string) $id] = true;
            }
        }

        return $commented;
    }
}
