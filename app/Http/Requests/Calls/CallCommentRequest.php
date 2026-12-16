<?php

declare(strict_types=1);

namespace App\Http\Requests\Calls;

use Illuminate\Foundation\Http\FormRequest;

final class CallCommentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:5000']];
    }

    public function comment(): string
    {
        return $this->string('comment')->value();
    }
}
