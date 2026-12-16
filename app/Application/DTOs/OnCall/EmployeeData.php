<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\Gender;

/**
 * An employee as submitted. Contacts are in display order; contacts of the employee
 * that are not in the list are removed.
 */
final readonly class EmployeeData
{
    /**
     * @param  list<ContactData>  $contacts
     */
    public function __construct(
        public string $name,
        public int $sort,
        public Gender $gender,
        public string $specialInstructions,
        public array $contacts = [],
    ) {}
}
