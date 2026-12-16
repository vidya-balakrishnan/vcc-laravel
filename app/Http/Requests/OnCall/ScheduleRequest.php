<?php

declare(strict_types=1);

namespace App\Http\Requests\OnCall;

use App\Application\DTOs\OnCall\ScheduleData;
use App\Domain\OnCall\DayRange;
use App\Domain\OnCall\ScheduleType;
use App\Domain\OnCall\Weekday;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * When a schedule applies and who is on it (.NET newSchedule / editSchedule). Employees must
 * belong to the DID, which the controller checks with {@see self::scheduleFor()}.
 */
class ScheduleRequest extends FormRequest
{
    private const string TIME = 'regex:/^([01]\d|2[0-3]):[0-5][05]$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->string('type')->toString();

        return [
            'type' => ['required', Rule::enum(ScheduleType::class)],
            'employees' => ['nullable', 'array', 'max:100'],
            'employees.*' => ['integer', 'distinct'],
            'days' => [Rule::requiredIf($type === ScheduleType::Days->value), 'array'],
            'days.*' => [Rule::enum(Weekday::class)],
            'from_time' => [Rule::requiredIf(in_array($type, ['2', '3', '4'], true)), 'nullable', self::TIME],
            'to_time' => [Rule::requiredIf(in_array($type, ['2', '3', '4'], true)), 'nullable', self::TIME],
            'start_date' => [Rule::requiredIf($type === ScheduleType::DateRange->value), 'nullable', 'date_format:Y-m-d'],
            'end_date' => [Rule::requiredIf($type === ScheduleType::DateRange->value), 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_day' => [Rule::requiredIf($type === ScheduleType::DayRange->value), 'nullable', Rule::enum(Weekday::class)],
            'end_day' => [Rule::requiredIf($type === ScheduleType::DayRange->value), 'nullable', Rule::enum(Weekday::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.required' => 'Select at least one day.',
            'from_time.required' => 'Choose a start time.',
            'to_time.required' => 'Choose an end time.',
            'from_time.regex' => 'Choose a time from the list.',
            'to_time.regex' => 'Choose a time from the list.',
            'start_date.required' => 'Enter a start date.',
            'end_date.required' => 'Enter an end date.',
            'end_date.after_or_equal' => 'The end date can\'t be before the start date.',
            'start_day.required' => 'Choose a start day.',
            'end_day.required' => 'Choose an end day.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('type') === ScheduleType::DateRange->value && $validator->errors()->isEmpty()
                && "{$this->string('end_date')} {$this->string('to_time')}" <= "{$this->string('start_date')} {$this->string('from_time')}") {
                $validator->errors()->add('end_date', 'The schedule must end after it starts.');
            }
        }];
    }

    /**
     * The schedule, once the employees are known to belong to the DID.
     *
     * @param  list<int>  $employeeIds  the DID's employees
     */
    public function scheduleFor(array $employeeIds): ScheduleData
    {
        $this->validate(['employees.*' => [Rule::in($employeeIds)]], ['employees.*.in' => 'Choose employees of this DID.']);

        $type = ScheduleType::from($this->string('type')->toString());
        $chosen = array_values(array_map(static fn(mixed $id): int => is_numeric($id) ? (int) $id : 0, (array) $this->input('employees', [])));
        $days = array_map(static fn(mixed $day): string => is_scalar($day) ? (string) $day : '', (array) $this->input('days', []));
        $from = $this->filled('from_time') ? $this->string('from_time')->toString() : null;
        $to = $this->filled('to_time') ? $this->string('to_time')->toString() : null;

        return match ($type) {
            ScheduleType::Always => new ScheduleData($type, $chosen),
            ScheduleType::Days => new ScheduleData($type, $chosen, array_values(array_filter(
                Weekday::cases(),
                static fn(Weekday $day): bool => in_array((string) $day->value, $days, true),
            )), $from, $to),
            ScheduleType::DateRange => new ScheduleData($type, $chosen, startDate: "{$this->string('start_date')} {$from}", endDate: "{$this->string('end_date')} {$to}"),
            ScheduleType::DayRange => new ScheduleData($type, $chosen, dayRange: new DayRange(
                Weekday::from($this->integer('start_day')),
                (string) $from,
                Weekday::from($this->integer('end_day')),
                (string) $to,
            )),
        };
    }
}
