<?php

declare(strict_types=1);

namespace App\Http\Requests\Manuals;

use App\Application\DTOs\ManualData;
use App\Domain\Manuals\ManualAudience;
use App\Models\Manual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Add / edit manual form (.NET AddManual / EditManual). Only PDF files are accepted:
 * the .NET portal saved any upload into its web root.
 */
final class ManualRequest extends FormRequest
{
    public const int MAX_KILOBYTES = 20_480;

    public function authorize(): bool
    {
        $this->manual() === null ? Gate::authorize('create', Manual::class) : Gate::authorize('update', $this->manual());

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ManualAudience::class)],
            'category' => ['required', 'integer', 'exists:manuals_category,anID'],
            'docFile' => [
                $this->manual() === null ? 'required' : 'nullable',
                'file',
                'extensions:pdf',
                'mimetypes:application/pdf',
                'max:' . self::MAX_KILOBYTES,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => 'audience', 'docFile' => 'PDF file'];
    }

    public function toData(): ManualData
    {
        $file = $this->file('docFile');

        return new ManualData(
            name: $this->string('name')->trim()->value(),
            description: $this->filled('description') ? $this->string('description')->trim()->value() : null,
            audience: ManualAudience::from($this->integer('type')),
            categoryId: $this->integer('category'),
            file: $file instanceof UploadedFile ? $file : null,
        );
    }

    private function manual(): ?Manual
    {
        $manual = $this->route('manual');

        return $manual instanceof Manual ? $manual : null;
    }
}
