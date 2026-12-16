<?php

declare(strict_types=1);

namespace App\Http\Requests\Calls;

use App\Application\DTOs\Calls\CallFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The Calls page filters (query string).
 */
final class CallFilterRequest extends FormRequest
{
    protected $redirectRoute = 'calls.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'account' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'to' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:from'],
            'tz' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', Rule::in(CallFilters::PAGE_SIZES)],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['from' => 'start date', 'to' => 'end date', 'per_page' => 'page size'];
    }

    public function toFilters(): CallFilters
    {
        $text = fn(string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->value() : null;

        return new CallFilters(
            account: $text('account'),
            search: $text('search'),
            from: $text('from'),
            to: $text('to'),
            timeZone: $text('tz'),
            page: $this->integer('page', 1),
            perPage: $this->integer('per_page', 25),
        );
    }
}
