<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\Calls\RecordingStream;
use App\Exceptions\RecordingUnavailableException;
use App\Models\Site;

/**
 * Call recordings stored on a site's XCally servers.
 */
interface RecordingSource
{
    /**
     * @param  string  $path  recording file, e.g. "/var/spool/asterisk/monitor/123.wav"
     * @param  string|null  $range  the browser's Range header, for seeking
     *
     * @throws RecordingUnavailableException
     */
    public function open(Site $site, string $path, ?string $range = null): RecordingStream;
}
