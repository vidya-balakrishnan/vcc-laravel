<?php

declare(strict_types=1);

namespace App\Application\Actions\Manuals;

use App\Application\DTOs\ManualData;
use App\Domain\Manuals\ManualFileName;
use App\Models\Manual;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\ConnectionInterface;
use RuntimeException;
use Throwable;

/**
 * Creates or updates a manual and its PDF. A replaced file is removed once the
 * record points at the new one (the .NET portal left old files behind and could
 * overwrite another manual's file with the same title).
 */
final readonly class SaveManual
{
    private Filesystem $disk;

    public function __construct(
        private ConnectionInterface $db,
        Filesystems $filesystems,
    ) {
        $this->disk = $filesystems->disk('manuals');
    }

    public function handle(ManualData $data, ?Manual $manual = null): Manual
    {
        $manual ??= new Manual();
        $oldFile = $manual->fileName;
        $newFile = $data->file === null ? null : $this->store($data, $manual);

        try {
            $this->db->transaction(function () use ($manual, $data, $newFile): void {
                $manual->fill([
                    'name' => $data->name,
                    'description' => $data->description,
                    'type' => $data->audience,
                    'category' => $data->categoryId,
                ]);

                if ($newFile !== null) {
                    $manual->fileName = $newFile;
                }

                $manual->save();
            });
        } catch (Throwable $e) {
            if ($newFile !== null) {
                $this->disk->delete($newFile);
            }

            throw $e;
        }

        if ($newFile !== null && $oldFile !== null && $oldFile !== $newFile && ! $this->referenced($oldFile)) {
            $this->disk->delete(basename($oldFile));
        }

        return $manual;
    }

    private function store(ManualData $data, Manual $manual): string
    {
        $name = ManualFileName::for(
            $data->name,
            fn(string $candidate): bool => $candidate !== $manual->fileName
                && ($this->disk->exists($candidate) || $this->referenced($candidate)),
        );

        if ($this->disk->putFileAs('', $data->file, $name) === false) {
            throw new RuntimeException("The manual file [{$name}] could not be stored.");
        }

        return $name;
    }

    private function referenced(string $fileName): bool
    {
        return Manual::query()->where('fileName', $fileName)->exists();
    }
}
