<?php

declare(strict_types=1);

namespace App\Application\DTOs;

use App\Domain\Manuals\ManualAudience;
use Illuminate\Http\UploadedFile;

final readonly class ManualData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ManualAudience $audience,
        public int $categoryId,
        public ?UploadedFile $file,
    ) {}
}
