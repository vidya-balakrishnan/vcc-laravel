<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\CallScripts;
use App\Exceptions\CallLogUnavailableException;

/**
 * In-memory replacement for the CallScripter SQL Server database.
 */
final class FakeCallScripts implements CallScripts
{
    /** @var array<string, list<array{field: string, value: string}>> */
    private array $scripts = [];

    private bool $available = true;

    /** @var list<list<string>> */
    public array $checked = [];

    /**
     * @param  array<string, string>  $fields
     */
    public function add(string $callId, array $fields): self
    {
        foreach ($fields as $field => $value) {
            $this->scripts[$callId][] = ['field' => $field, 'value' => $value];
        }

        return $this;
    }

    public function unavailable(): self
    {
        $this->available = false;

        return $this;
    }

    public function withData(array $callIds): array
    {
        $this->checked[] = $callIds;

        if (! $this->available) {
            return [];
        }

        $found = [];

        foreach ($callIds as $callId) {
            if (isset($this->scripts[$callId])) {
                $found[$callId] = true;
            }
        }

        return $found;
    }

    public function fields(string $callId): array
    {
        if (! $this->available) {
            throw new CallLogUnavailableException('Call Scripter is unavailable.');
        }

        return $this->scripts[$callId] ?? [];
    }
}
