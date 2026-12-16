<?php

declare(strict_types=1);

namespace App\Http\Requests\OnCall;

/**
 * An on-call list's title; a new list also gets its first schedule (.NET newList).
 */
final class CallListRequest extends ScheduleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $title = ['title' => ['required', 'string', 'max:255']];

        return $this->isMethod('post')
            ? [...$title, 'did' => ['required', 'integer', 'min:1'], ...parent::rules()]
            : $title;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['title.required' => 'Enter a list title.', ...parent::messages()];
    }

    public function title(): string
    {
        return trim($this->string('title')->toString());
    }
}
