<?php

declare(strict_types=1);

namespace App\Domain\Calls;

/**
 * The "Type" badge of a call (.NET loadCalls inBnd/outBnd/msgBnd/patchBnd/surveyBnd).
 */
enum CallKind: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
    case ManualEntry = 'manual';
    case Transfer = 'transfer';
    case SurveyTransfer = 'survey';

    public function label(): string
    {
        return match ($this) {
            self::Inbound => 'Inbound',
            self::Outbound => 'Outbound',
            self::ManualEntry => 'Manual entry',
            self::Transfer => 'Transfer',
            self::SurveyTransfer => 'Survey transfer',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Inbound => 'brand',
            self::Outbound => 'green',
            self::ManualEntry => 'amber',
            self::Transfer => 'violet',
            self::SurveyTransfer => 'rose',
        };
    }
}
