<?php

declare(strict_types=1);

namespace App\Application\DTOs\OnCall;

use App\Domain\OnCall\Gender;

/**
 * An employee of a DID (ccact_employees), the people on-call lists are made of.
 */
final readonly class Employee
{
    /**
     * @param  list<EmployeeContact>  $contacts
     */
    public function __construct(
        public int $id,
        public int $accountId,
        public int $didId,
        public string $name,
        public int $sort,
        public Gender $gender,
        public string $specialInstructions,
        public array $contacts = [],
    ) {}
}
