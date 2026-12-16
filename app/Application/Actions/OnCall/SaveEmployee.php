<?php

declare(strict_types=1);

namespace App\Application\Actions\OnCall;

use App\Application\Contracts\OnCallDirectory;
use App\Application\DTOs\Minders\MinderDid;
use App\Application\DTOs\OnCall\ContactData;
use App\Application\DTOs\OnCall\Employee;
use App\Application\DTOs\OnCall\EmployeeContact;
use App\Application\DTOs\OnCall\EmployeeData;
use App\Application\DTOs\OnCall\SmsCarrier;
use App\Domain\OnCall\ContactType;
use App\Domain\OnCall\EditLog;
use App\Domain\OnCall\TwoWaySms;
use App\Exceptions\OnCallReadOnlyException;
use App\Models\Site;
use App\Models\User;

/**
 * Adds or changes an employee with their contacts and records the change in the
 * account's OpenAnswer history (.NET saveEmployee), all in one transaction.
 */
final readonly class SaveEmployee
{
    public function __construct(
        private OnCallDirectory $directory,
        private EnsureOnCallWrites $ensureWrites,
    ) {}

    /**
     * @throws OnCallReadOnlyException
     *
     * @return int the employee id
     */
    public function handle(Site $site, MinderDid $did, ?Employee $employee, EmployeeData $data, User $user): int
    {
        $this->ensureWrites->handle();

        $carriers = [];

        foreach ($this->directory->carriers($site) as $carrier) {
            $carriers[$carrier->id] = $carrier;
        }

        return $this->directory->transaction($site, function () use ($site, $did, $employee, $data, $user, $carriers): int {
            $id = $employee->id ?? $this->directory->createEmployee($site, $did, $data);

            if ($employee !== null) {
                $this->directory->updateEmployee($site, $employee->id, $data);
            }

            $this->directory->syncContacts($site, $did, $id, $this->contacts($did, $employee, $data, $carriers));
            $this->directory->logEmployeeChange($site, $did, $id, 'edit', EditLog::description(self::summary($user, $data, $carriers)), ChangedBy::label($user));

            return $id;
        });
    }

    /**
     * @param  array<int, SmsCarrier>  $carriers
     *
     * @return list<EmployeeContact>
     */
    private function contacts(MinderDid $did, ?Employee $employee, EmployeeData $data, array $carriers): array
    {
        $existing = [];

        foreach ($employee->contacts ?? [] as $contact) {
            $existing[$contact->id] = $contact;
        }

        $contacts = [];

        foreach ($data->contacts as $index => $contact) {
            $current = $contact->id !== null ? ($existing[$contact->id] ?? null) : null;

            if ($contact->id !== null && $current === null) {
                continue;
            }

            $contacts[] = $current !== null && $current->kind() === null
                ? new EmployeeContact($current->id, $current->type, $current->label, $contact->contact, $current->ext, $current->carrierId, $index + 1)
                : self::contact($current->id ?? 0, $contact, $did, $carriers, $index + 1);
        }

        return $contacts;
    }

    /**
     * @param  array<int, SmsCarrier>  $carriers
     */
    private static function contact(int $id, ContactData $contact, MinderDid $did, array $carriers, int $sort): EmployeeContact
    {
        $carrier = $contact->type === ContactType::Text && $contact->carrierId !== null ? ($carriers[$contact->carrierId] ?? null) : null;

        if ($carrier !== null && TwoWaySms::applies($carrier->address)) {
            return new EmployeeContact($id, ContactType::Email->value, ContactType::Text->label(), TwoWaySms::address($contact->contact, $did->number, $carrier->address), sort: $sort);
        }

        return new EmployeeContact(
            $id,
            $contact->type->value,
            $contact->type->label(),
            $contact->contact,
            $contact->type === ContactType::Phone ? $contact->ext : '',
            $contact->type === ContactType::Text ? $carrier?->id : null,
            $sort,
        );
    }

    /**
     * What changed, for OpenAnswer's history (HTML, as .NET wrote it).
     *
     * @param  array<int, SmsCarrier>  $carriers
     */
    private static function summary(User $user, EmployeeData $data, array $carriers): string
    {
        $lines = [
            'Name: ' . $data->name,
            'Sort: ' . $data->sort,
            'Gender: ' . $data->gender->label(),
            'Special instructions: ' . $data->specialInstructions,
        ];

        foreach ($data->contacts as $contact) {
            $detail = match ($contact->type) {
                ContactType::Phone => $contact->ext !== '' ? "{$contact->contact} ext. {$contact->ext}" : $contact->contact,
                ContactType::Text => trim($contact->contact . ' ' . ($contact->carrierId !== null ? '(' . ($carriers[$contact->carrierId]->name ?? 'carrier ' . $contact->carrierId) . ')' : '')),
                ContactType::Email => $contact->contact,
            };
            $lines[] = $contact->type->label() . ': ' . $detail;
        }

        return ChangedBy::header($user) . implode('<br>', array_map(static fn(string $line): string => htmlspecialchars($line, ENT_QUOTES), $lines));
    }
}
