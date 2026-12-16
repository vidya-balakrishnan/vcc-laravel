<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * The site/account pairs a multi-site client can see.
 *
 * Legacy storage keeps them in two parallel comma-separated columns:
 * users.siteList ("6,28") and users.account ("TAC-5735,19152963119").
 */
final readonly class SiteAccountList
{
    /** @var list<SiteAccount> */
    private array $pairs;

    /**
     * @param  list<SiteAccount>  $pairs
     */
    public function __construct(array $pairs)
    {
        $unique = [];

        foreach ($pairs as $pair) {
            $unique[$pair->key()] ??= $pair;
        }

        $this->pairs = array_values($unique);
    }

    public static function fromLegacy(?string $siteList, ?string $accounts): self
    {
        $sites = explode(',', (string) $siteList);
        $numbers = explode(',', (string) $accounts);
        $pairs = [];

        foreach ($sites as $index => $site) {
            $site = trim($site);
            $number = trim($numbers[$index] ?? '');

            if (ctype_digit($site) && $number !== '') {
                $pairs[] = new SiteAccount((int) $site, $number);
            }
        }

        return new self($pairs);
    }

    /**
     * @return array{siteList: string, account: string}
     */
    public function toLegacy(): array
    {
        return [
            'siteList' => implode(',', $this->siteIds()),
            'account' => implode(',', $this->accountNumbers()),
        ];
    }

    /**
     * @return list<SiteAccount>
     */
    public function pairs(): array
    {
        return $this->pairs;
    }

    /**
     * @return list<int>
     */
    public function siteIds(): array
    {
        return array_map(static fn(SiteAccount $pair): int => $pair->siteId, $this->pairs);
    }

    /**
     * @return list<string>
     */
    public function accountNumbers(): array
    {
        return array_map(static fn(SiteAccount $pair): string => $pair->accountNumber, $this->pairs);
    }

    /**
     * @return list<string>
     */
    public function accountsAt(int $siteId): array
    {
        $pairs = array_filter($this->pairs, static fn(SiteAccount $pair): bool => $pair->siteId === $siteId);

        return array_values(array_map(static fn(SiteAccount $pair): string => $pair->accountNumber, $pairs));
    }

    public function firstSiteId(): ?int
    {
        return $this->pairs[0]->siteId ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->pairs === [];
    }
}
