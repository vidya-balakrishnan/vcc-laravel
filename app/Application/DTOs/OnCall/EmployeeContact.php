<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\ContactType;
use App\Domain\OnCall\TwoWaySms;

/**
 * A phone number, email address or text number of an employee (ccact_employees_contacts).
 * OpenAnswer has more contact types than the portal creates; those keep their raw type.
 */
final readonly class EmployeeContact
{
    public function __construct(
        public int $id,
        public int $type,
        public string $label,
        public string $contact,
        public string $ext = '',
        public ?int $carrierId = null,
        public int $sort = 0,
    ) {}

    public function kind(): ?ContactType
    {
        return ContactType::tryFrom($this->type);
    }

    /**
     * Texts through the 2-way SMS gateway are stored as email addresses ({@see TwoWaySms}).
     */
    public function isTwoWaySms(): bool
    {
        return $this->type === ContactType::Email->value && TwoWaySms::applies($this->contact);
    }

    /**
     * How the contact is edited: a 2-way SMS address as a text to the mobile number at its gateway.
     *
     * @return array{type: ?ContactType, contact: string, gateway: ?string}
     */
    public function editable(): array
    {
        if (! $this->isTwoWaySms()) {
            return ['type' => $this->kind(), 'contact' => $this->contact, 'gateway' => null];
        }

        [$local, $gateway] = explode('@', $this->contact, 2) + [1 => ''];
        $mobile = str_contains($local, '_') ? substr($local, strrpos($local, '_') + 1) : $local;

        return ['type' => ContactType::Text, 'contact' => $mobile, 'gateway' => $gateway];
    }
}
