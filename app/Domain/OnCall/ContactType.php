<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * Kinds of employee contact the portal creates (ccact_employees_contacts.contact_type).
 */
enum ContactType: int
{
    case Phone = 1;
    case Email = 3;
    case Text = 5;

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Phone',
            self::Email => 'Email',
            self::Text => 'Text',
        };
    }
}
