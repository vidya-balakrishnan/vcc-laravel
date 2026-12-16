<?php

declare(strict_types=1);

namespace App\Http\Requests\Manuals;

use App\Models\ManualCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class ManualCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $this->category() === null ? Gate::authorize('create', ManualCategory::class) : Gate::authorize('update', $this->category());

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catName' => ['required', 'string', 'max:250', function (string $attribute, mixed $value, Closure $fail): void {
                $taken = ManualCategory::query()
                    ->whereRaw('LOWER(TRIM(catName)) = ?', [mb_strtolower(trim((string) (is_scalar($value) ? $value : '')))])
                    ->when($this->category() !== null, fn($q) => $q->whereKeyNot($this->category()?->anID))
                    ->exists();

                if ($taken) {
                    $fail('A category with this name already exists.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['catName' => 'category name'];
    }

    public function name(): string
    {
        return $this->string('catName')->trim()->value();
    }

    private function category(): ?ManualCategory
    {
        $category = $this->route('manualCategory');

        return $category instanceof ManualCategory ? $category : null;
    }
}
