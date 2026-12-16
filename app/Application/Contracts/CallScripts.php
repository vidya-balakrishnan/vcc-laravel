<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Exceptions\CallLogUnavailableException;

/**
 * Script fields the agent filled in during a call (CallScripter SQL Server database).
 */
interface CallScripts
{
    /**
     * Which of these calls have script data. An unreachable server means none.
     *
     * @param  list<string>  $callIds
     *
     * @return array<string, true>
     */
    public function withData(array $callIds): array;

    /**
     * @throws CallLogUnavailableException
     *
     * @return list<array{field: string, value: string}>
     */
    public function fields(string $callId): array;
}
