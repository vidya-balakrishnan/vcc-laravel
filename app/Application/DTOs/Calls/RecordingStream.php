<?php

declare(strict_types=1);

namespace App\Application\DTOs\Calls;

use Psr\Http\Message\StreamInterface;

/**
 * An open recording: 200 for the whole file or 206 for a requested range.
 */
final readonly class RecordingStream
{
    /**
     * @param  array<string, string>  $headers  Content-Type, Content-Length, Content-Range, Accept-Ranges
     */
    public function __construct(
        public int $status,
        public array $headers,
        public StreamInterface $body,
        public string $fileName,
    ) {}
}
