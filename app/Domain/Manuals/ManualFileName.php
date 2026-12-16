<?php

declare(strict_types=1);

namespace App\Domain\Manuals;

/**
 * Builds the stored file name of a manual from its title, like the .NET portal
 * ("Client Portal Guide" => "Client_Portal_Guide.pdf"), but restricted to safe
 * characters and made unique instead of overwriting another manual's file.
 */
final class ManualFileName
{
    /**
     * @param  callable(string): bool  $isTaken
     */
    public static function for(string $title, callable $isTaken, string $extension = 'pdf'): string
    {
        $base = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $title), '_');
        $base = substr($base !== '' ? $base : 'manual', 0, 120);

        $candidate = "{$base}.{$extension}";

        for ($n = 2; $isTaken($candidate); $n++) {
            $candidate = "{$base}_{$n}.{$extension}";
        }

        return $candidate;
    }
}
