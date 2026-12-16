<?php

declare(strict_types=1);

namespace App\Domain\Calls;

use DateTimeImmutable;

/**
 * What a user typed in the Calls search box (.NET CallsController.loadCalls).
 *
 * A date or time becomes a window: a day, an hour (time on the hour) or a minute.
 * Anything else searches unique id, DID/DOD, caller id and agent.
 */
final readonly class CallSearchTerm
{
    /** Formats accepted as a date search; anything else is text. */
    private const array DATE_FORMATS = ['!m/d/Y', '!Y-m-d'];

    private const array DATE_TIME_FORMATS = ['!m/d/Y g:i A', '!m/d/Y H:i', '!Y-m-d H:i', '!Y-m-d H:i:s', '!Y-m-d\TH:i'];

    private function __construct(
        public ?string $text,
        public ?TimeWindow $window,
    ) {}

    public static function parse(?string $input): self
    {
        $input = trim((string) $input);

        if ($input === '') {
            return new self(null, null);
        }

        foreach (self::DATE_FORMATS as $format) {
            $day = self::strict($format, $input);

            if ($day !== null) {
                return new self(null, new TimeWindow($day, $day->modify('+1 day')));
            }
        }

        foreach (self::DATE_TIME_FORMATS as $format) {
            $moment = self::strict($format, strtoupper($input));

            if ($moment !== null) {
                $length = match (true) {
                    $moment->format('H:i') === '00:00' => '+1 day',
                    $moment->format('i') === '00' => '+1 hour',
                    default => '+1 minute',
                };

                return new self(null, new TimeWindow($moment, $moment->modify($length)));
            }
        }

        return new self(mb_substr($input, 0, 100), null);
    }

    public function isEmpty(): bool
    {
        return $this->text === null && $this->window === null;
    }

    private static function strict(string $format, string $input): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat($format, $input);
        $errors = DateTimeImmutable::getLastErrors();

        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $parsed;
    }
}
