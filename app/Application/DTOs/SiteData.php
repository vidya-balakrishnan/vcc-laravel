<?php

declare(strict_types=1);

namespace App\Application\DTOs;

/**
 * Validated values of the site form. Passwords are null when they should be kept.
 */
final readonly class SiteData
{
    /**
     * @param  array<string, string|bool>  $attributes  plain (non-secret) site columns
     */
    public function __construct(
        public array $attributes,
        #[\SensitiveParameter]
        public ?string $xcallyPassword,
        #[\SensitiveParameter]
        public ?string $oaPassword,
    ) {}
}
