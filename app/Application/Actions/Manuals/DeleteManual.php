<?php

declare(strict_types=1);

namespace App\Application\Actions\Manuals;

use App\Models\Manual;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Database\ConnectionInterface;

final readonly class DeleteManual
{
    public function __construct(
        private ConnectionInterface $db,
        private Filesystems $filesystems,
    ) {}

    public function handle(Manual $manual): void
    {
        $file = $manual->fileName;

        $this->db->transaction(static fn(): ?bool => $manual->delete());

        if ($file !== null && $file !== '' && ! Manual::query()->where('fileName', $file)->exists()) {
            $this->filesystems->disk('manuals')->delete(basename($file));
        }
    }
}
