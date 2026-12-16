<?php

declare(strict_types=1);

namespace App\Http\Requests\OnCall;

use App\Application\DTOs\OnCall\ContactData;
use App\Application\DTOs\OnCall\EmployeeData;
use App\Domain\OnCall\ContactType;
use App\Domain\OnCall\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An employee and their contacts, in display order (.NET newEmployee / loadEmployee).
 * Text carriers must be OpenAnswer carriers, which the controller checks with {@see self::employeeFor()}.
 */
final class EmployeeRequest extends FormRequest
{
    /**
     * Rows marked "Remove" and empty new rows are dropped; contacts left out are deleted on save.
     */
    protected function prepareForValidation(): void
    {
        $rows = $this->input('contacts', []);

        $this->merge(['contacts' => array_filter(is_array($rows) ? $rows : [], static fn(mixed $row): bool => is_array($row)
            && empty($row['remove'])
            && ! (self::text($row['id'] ?? '') === '' && self::text($row['contact'] ?? '') === ''))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'did' => [$this->isMethod('post') ? 'required' : 'nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'between:0,9999'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'special_instructions' => ['nullable', 'string', 'max:20000'],
            'contacts' => ['nullable', 'array', 'max:50'],
            'contacts.*.id' => ['nullable', 'integer', 'min:1'],
            'contacts.*.type' => ['required', 'integer'],
            'contacts.*.contact' => ['required', 'string', 'max:200'],
            'contacts.*.ext' => ['nullable', 'string', 'max:10'],
            'contacts.*.carrier' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the employee\'s name.',
            'contacts.*.contact.required' => 'Enter the contact or remove the row.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ($this->contactRows() as $key => $row) {
                $value = $row['contact'];
                $type = ContactType::tryFrom($row['type']);

                // Existing contacts may have types OpenAnswer added; only their value can change.
                if ($type === null && $row['id'] === '') {
                    $validator->errors()->add("contacts.{$key}.type", 'Choose phone, email or text.');
                }

                if ($type === ContactType::Email && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    $validator->errors()->add("contacts.{$key}.contact", 'Enter a valid email address.');
                }

                if (in_array($type, [ContactType::Phone, ContactType::Text], true) && preg_match('/^[\d\s().+\-]{7,20}$/', $value) !== 1 && ! str_contains($value, '@')) {
                    $validator->errors()->add("contacts.{$key}.contact", 'Enter a valid phone number.');
                }

                if ($type === ContactType::Text && $row['carrier'] === '' && ! str_contains($value, '@')) {
                    $validator->errors()->add("contacts.{$key}.carrier", 'Choose the carrier.');
                }
            }
        }];
    }

    /**
     * @param  list<int>  $carrierIds
     */
    public function employeeFor(array $carrierIds): EmployeeData
    {
        $this->validate(['contacts.*.carrier' => ['nullable', Rule::in($carrierIds)]], ['contacts.*.carrier.in' => 'Choose a carrier from the list.']);

        $contacts = [];

        foreach ($this->contactRows() as $row) {
            $known = ContactType::tryFrom($row['type']);
            $type = $known ?? ContactType::Phone;
            $contacts[] = new ContactData(
                $row['id'] !== '' ? (int) $row['id'] : null,
                $type,
                in_array($known, [ContactType::Phone, ContactType::Text], true) ? self::phone($row['contact']) : $row['contact'],
                $type === ContactType::Phone ? $row['ext'] : '',
                $type === ContactType::Text && $row['carrier'] !== '' ? (int) $row['carrier'] : null,
            );
        }

        return new EmployeeData(
            trim($this->string('name')->toString()),
            $this->integer('sort'),
            Gender::from($this->integer('gender')),
            $this->string('special_instructions')->toString(),
            $contacts,
        );
    }

    /**
     * @return array<array-key, array{id: string, type: int, contact: string, ext: string, carrier: string}>
     */
    private function contactRows(): array
    {
        $rows = $this->input('contacts', []);
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $key => $row) {
            if (is_array($row)) {
                $clean[$key] = [
                    'id' => self::text($row['id'] ?? ''),
                    'type' => (int) self::text($row['type'] ?? ''),
                    'contact' => self::text($row['contact'] ?? ''),
                    'ext' => self::text($row['ext'] ?? ''),
                    'carrier' => self::text($row['carrier'] ?? ''),
                ];
            }
        }

        return $clean;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Without spaces, brackets, dots and dashes; anything with "@" (a texting address) is kept.
     */
    private static function phone(string $value): string
    {
        return str_contains($value, '@') ? $value : (string) preg_replace('/[\s().\-]+/', '', $value);
    }
}
