<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * The description OpenAnswer shows for a change in its account history (ccact_accounts_edits).
 * OpenAnswer is a PHP application and unserializes this column; .NET built the string by hand.
 */
final class EditLog
{
    public static function description(string $newValues): string
    {
        return serialize(['label' => ['Portal Edit'], 'old_values' => [''], 'new_values' => [$newValues]]);
    }
}
