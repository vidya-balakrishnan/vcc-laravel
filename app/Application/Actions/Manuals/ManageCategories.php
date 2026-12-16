<?php

declare(strict_types=1);

namespace App\Application\Actions\Manuals;

use App\Exceptions\CategoryInUseException;
use App\Models\ManualCategory;
use Illuminate\Database\ConnectionInterface;

/**
 * Category operations of the .NET ManualCategories screen.
 */
final readonly class ManageCategories
{
    public function __construct(private ConnectionInterface $db) {}

    /**
     * Adds a category at the end of the list (the .NET code crashed when there were none).
     */
    public function handle(string $name): ManualCategory
    {
        return $this->db->transaction(static function () use ($name): ManualCategory {
            $last = ManualCategory::query()->max('sort');

            return ManualCategory::query()->create(['catName' => $name, 'sort' => (is_numeric($last) ? (int) $last : 0) + 1]);
        });
    }

    /**
     * Swaps a category with its neighbour. Legacy sort values may be NULL or
     * duplicated, so the whole list is renumbered 1..n first.
     */
    public function move(ManualCategory $category, string $direction): void
    {
        $this->db->transaction(function () use ($category, $direction): void {
            $ids = $this->orderedIds();
            $position = array_search($category->anID, $ids, true);
            $target = $direction === 'up' ? $position - 1 : $position + 1;

            if ($position === false || ! isset($ids[$target])) {
                return;
            }

            [$ids[$position], $ids[$target]] = [$ids[$target], $ids[$position]];

            foreach ($ids as $index => $id) {
                ManualCategory::query()->whereKey($id)->update(['sort' => $index + 1]);
            }
        });
    }

    /**
     * @throws CategoryInUseException
     */
    public function delete(ManualCategory $category): void
    {
        $count = $category->manuals()->count();

        if ($count > 0) {
            throw CategoryInUseException::withManuals($count);
        }

        $category->delete();
    }

    /**
     * @return list<int>
     */
    private function orderedIds(): array
    {
        return array_values(ManualCategory::query()
            ->orderByRaw('sort IS NULL')->orderBy('sort')->orderBy('anID')
            ->pluck('anID')
            ->map(static fn(mixed $id): int => (int) (is_numeric($id) ? $id : 0))
            ->all());
    }
}
