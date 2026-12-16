<?php

declare(strict_types=1);

namespace App\Domain\OnCall;

/**
 * ccact_employees.gender, which operators see as a pronoun hint.
 */
enum Gender: int
{
    case NotSpecified = 0;
    case Female = 1;
    case Male = 2;

    public function label(): string
    {
        return match ($this) {
            self::NotSpecified => 'Not specified',
            self::Female => 'Female',
            self::Male => 'Male',
        };
    }
}
