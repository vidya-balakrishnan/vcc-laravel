<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * Call types a client may dispatch, stored in users.callTypes as "account:callTypeId|...".
 */
final readonly class CallTypeSelection
{
    /**
     * @param  list<string>  $values  "account:callTypeId" entries
     */
    private function __construct(private array $values) {}

    public static function value(string $accountNumber, int $callTypeId): string
    {
        return "{$accountNumber}:{$callTypeId}";
    }

    public static function fromLegacy(?string $callTypes): self
    {
        return self::fromValues(explode('|', (string) $callTypes));
    }

    /**
     * @param  array<mixed>  $values
     */
    public static function fromValues(array $values): self
    {
        $valid = [];

        foreach ($values as $value) {
            if (is_string($value) && preg_match('/^[^:|,]+:\d+$/', trim($value)) === 1) {
                $valid[trim($value)] = true;
            }
        }

        return new self(array_keys($valid));
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * @return list<string>
     */
    public function accountNumbers(): array
    {
        return array_values(array_unique(array_map(
            static fn(string $value): string => substr($value, 0, (int) strrpos($value, ':')),
            $this->values,
        )));
    }

    public function toLegacy(): ?string
    {
        return $this->values === [] ? null : implode('|', $this->values);
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }
}
