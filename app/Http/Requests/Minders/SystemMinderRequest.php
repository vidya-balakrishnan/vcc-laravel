<?php

declare(strict_types=1);

namespace App\Http\Requests\Minders;

use App\Application\Actions\Minders\SaveSystemMinder;
use App\Application\DTOs\Minders\SystemMinderData;
use App\Domain\Minders\MinderFrequency;
use App\Domain\Minders\MinderSchedule;
use App\Models\Site;
use App\Models\SystemMinder;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * System minder form (.NET Minders/System doMndrSave checks, enforced on the server).
 */
final class SystemMinderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = ! $this->route('systemMinder') instanceof SystemMinder;
        $frequency = MinderFrequency::tryFrom($this->integer('frequency'));

        return [
            'name' => $creating
                ? ['required', 'string', 'max:100', Rule::unique('minders.system_minders', 'name')->where('site', $this->siteId())]
                : ['nullable'],
            'email' => ['required', 'string', 'max:500'],
            'announcement' => ['required', 'string', 'max:5000'],
            'start' => ['required', 'date_format:Y-m-d\TH:i'],
            'end' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:start'],
            'frequency' => ['required', Rule::enum(MinderFrequency::class)],
            'repeat_hours' => [$frequency === MinderFrequency::Hourly ? 'required' : 'nullable', 'integer', 'between:1,24'],
            'days' => [$frequency?->usesDays() === true ? 'required' : 'nullable', 'array'],
            'days.*' => [Rule::in(MinderSchedule::DAYS)],
            'active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'A minder with that name already exists at this site.',
            'repeat_hours.required' => 'Enter how many hours to repeat.',
            'repeat_hours.between' => 'Enter between 1 and 24 hours.',
            'days.required' => 'Select at least one day.',
            'end.after' => 'The end must be after the start.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['announcement' => 'message', 'start' => 'start date', 'end' => 'end date', 'repeat_hours' => 'repeat hours'];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ($this->emails() as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $validator->errors()->add('email', "“{$email}” is not a valid email address.");
                }
            }
        }];
    }

    public function toData(Site $site): SystemMinderData
    {
        $zone = SaveSystemMinder::zone($site);
        $frequency = MinderFrequency::from($this->integer('frequency'));

        return new SystemMinderData(
            name: $this->string('name')->trim()->value(),
            emails: $this->emails(),
            announcement: $this->string('announcement')->trim()->value(),
            start: self::utc($this->string('start')->value(), $zone),
            end: $this->filled('end') ? self::utc($this->string('end')->value(), $zone) : null,
            frequency: $frequency,
            repeatHours: $this->integer('repeat_hours'),
            days: $frequency->usesDays() ? array_values(array_intersect(MinderSchedule::DAYS, array_filter($this->array('days'), is_string(...)))) : [],
            active: $this->boolean('active'),
        );
    }

    /**
     * Addresses separated by commas or semicolons (.NET turned ";" into ",").
     *
     * @return list<string>
     */
    private function emails(): array
    {
        $parts = preg_split('/[,;]/', $this->string('email')->value()) ?: [];

        return array_values(array_filter(array_map(trim(...), $parts), static fn(string $email): bool => $email !== ''));
    }

    private function siteId(): int
    {
        /** @var User $user */
        $user = $this->user();

        return (int) $user->site;
    }

    private static function utc(string $local, DateTimeZone $zone): DateTimeImmutable
    {
        return (new DateTimeImmutable($local, $zone))->setTimezone(new DateTimeZone('UTC'));
    }
}
