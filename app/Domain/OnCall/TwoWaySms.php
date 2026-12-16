<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * Texts through AnswerNet's 2-way SMS gateway are stored as an email address of the form
 * "{DID}_{mobile}@{gateway}", so replies can be matched to the DID (.NET saveEmployee).
 */
final class TwoWaySms
{
    private const string GATEWAY = '2waysms.answernet.com';

    public static function applies(string $carrierAddress): bool
    {
        return str_contains($carrierAddress, self::GATEWAY);
    }

    public static function address(string $contact, string $didNumber, string $carrierAddress): string
    {
        $suffix = '@' . $carrierAddress;
        $contact = str_ends_with($contact, $suffix) ? substr($contact, 0, -strlen($suffix)) : $contact;
        $did = str_replace('+1', '', $didNumber);

        if (! str_starts_with($contact, $did) && ! str_contains($contact, '_')) {
            $contact = "{$did}_{$contact}";
        }

        return $contact . $suffix;
    }
}
