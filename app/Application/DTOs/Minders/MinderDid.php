<?php

declare(strict_types=1);

namespace App\Application\DTOs\Minders;

/**
 * A DID (ccact_did_numbers) of an OpenAnswer account.
 */
final readonly class MinderDid
{
    public function __construct(
        public int $id,
        public string $company,
        public string $number,
        public MinderAccount $account,
    ) {}

    /**
     * "(800) 555-0100" for 10-digit numbers (.NET loadDIDs).
     */
    public function formattedNumber(): string
    {
        $digits = str_replace(['+1', '+'], '', $this->number);

        return preg_match('/^\d{10}$/', $digits) === 1
            ? sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6))
            : $digits;
    }
}
