<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

/**
 * A text-message carrier (ccact_sms_carriers); its address is the email-to-SMS domain.
 */
final readonly class SmsCarrier
{
    public function __construct(
        public int $id,
        public string $name,
        public string $address,
    ) {}
}
