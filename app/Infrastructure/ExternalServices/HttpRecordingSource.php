<?php

declare(strict_types=1);

namespace App\Infrastructure\ExternalServices;

use App\Application\Contracts\RecordingSource;
use App\Application\DTOs\Calls\RecordingStream;
use App\Exceptions\RecordingUnavailableException;
use App\Models\Site;
use Illuminate\Http\Client\Factory as HttpFactory;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Streams recordings from the site's XCally URL, falling back to the alternate URL
 * (.NET S3RecordingUrls.Resolve). The browser never sees the server address.
 *
 * Not yet migrated: signed S3 links for alternate URLs that point at an S3 bucket.
 */
final readonly class HttpRecordingSource implements RecordingSource
{
    private const array PASSED_HEADERS = ['Content-Type', 'Content-Length', 'Content-Range', 'Accept-Ranges'];

    public function __construct(
        private HttpFactory $http,
        private LoggerInterface $logger,
        private int $timeoutSeconds = 60,
    ) {}

    public function open(Site $site, string $path, ?string $range = null): RecordingStream
    {
        $webPath = self::webPath($path);

        foreach (self::baseUrls($site) as $base) {
            $url = rtrim($base, '/') . '/' . implode('/', array_map(rawurlencode(...), explode('/', $webPath)));

            try {
                $response = $this->http
                    ->withOptions(['stream' => true])
                    ->connectTimeout(5)
                    ->timeout($this->timeoutSeconds)
                    ->withHeaders($range !== null && preg_match('/^bytes=\d*-\d*$/', $range) === 1 ? ['Range' => $range] : [])
                    ->get($url);
            } catch (Throwable $e) {
                $this->logger->warning('Recording server {host} failed: {message}', ['host' => parse_url($base, PHP_URL_HOST), 'message' => $e->getMessage()]);

                continue;
            }

            if (in_array($response->status(), [200, 206], true)) {
                $headers = ['Content-Type' => 'audio/wav', 'Accept-Ranges' => 'bytes'];

                foreach (self::PASSED_HEADERS as $name) {
                    if ($response->header($name) !== '') {
                        $headers[$name] = $response->header($name);
                    }
                }

                return new RecordingStream($response->status(), $headers, $response->toPsrResponse()->getBody(), basename($webPath));
            }
        }

        throw new RecordingUnavailableException('The recording is not available.');
    }

    /**
     * "/var/spool/asterisk/monitor/1.wav" → "files/monitor/1.wav" (.NET ToRecordingWebPath).
     */
    private static function webPath(string $path): string
    {
        return ltrim(str_replace(['\\', '/var/spool/asterisk'], ['/', 'files'], $path), '/');
    }

    /**
     * @return list<string>
     */
    private static function baseUrls(Site $site): array
    {
        $urls = [];

        foreach ([(string) $site->xcallyURL, (string) $site->xcallyURL2] as $url) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            $usable = str_starts_with($url, 'http') && ! str_contains($host, 'amazonaws.com');

            if ($usable && ! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
