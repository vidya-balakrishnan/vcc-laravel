<?php

declare(strict_types=1);

namespace App\Http\Requests\Minders;

use App\Application\DTOs\Minders\MessageMinderData;
use App\Application\DTOs\Minders\MinderOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Message minder form. The call type and contact must belong to the DID, which the
 * controller checks with {@see self::validateAgainst()} once it has loaded the DID's options.
 */
final class MessageMinderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'did' => [$this->isMethod('post') ? 'required' : 'nullable', 'integer', 'min:1'],
            'call_type' => ['required', 'integer'],
            'contact' => ['required', 'integer'],
            'minutes' => ['required', 'integer', 'between:1,999'],
        ];
    }

    /**
     * @param  list<MinderOption>  $callTypes
     * @param  list<MinderOption>  $contacts
     */
    public function validateAgainst(array $callTypes, array $contacts): MessageMinderData
    {
        $this->validate([
            'call_type' => [Rule::in(self::ids($callTypes))],
            'contact' => [Rule::in(self::ids($contacts))],
        ], [
            'call_type.in' => 'Choose one of this DID\'s call types.',
            'contact.in' => 'Choose one of this DID\'s contacts.',
        ]);

        return new MessageMinderData($this->integer('call_type'), $this->integer('contact'), $this->integer('minutes'));
    }

    /**
     * @param  list<MinderOption>  $options
     *
     * @return list<int>
     */
    private static function ids(array $options): array
    {
        return array_map(static fn(MinderOption $option): int => $option->id, $options);
    }
}
