<?php

declare(strict_types=1);

namespace App\Http\Requests\SystemUsers;

use App\Application\DTOs\SystemUserData;
use App\Domain\Users\SystemPermission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

final class UpdateSystemUserRequest extends SystemUserRequest
{
    public function authorize(): bool
    {
        // Gate::authorize keeps the policy's 404 for hidden accounts (a bool would turn it into 403).
        Gate::authorize('update', $this->target());

        return true;
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $editingSelf = $this->user()?->is($this->target()) === true;

                if ($editingSelf && ! in_array(SystemPermission::ManageSystemAdmins, $this->permissions(), true)) {
                    $validator->errors()->add('permissions', 'You cannot remove your own System Admins permission.');
                }
            },
        ];
    }

    public function toData(): SystemUserData
    {
        $data = parent::toData();

        // The username cannot be changed after creation.
        return new SystemUserData(
            firstName: $data->firstName,
            lastName: $data->lastName,
            email: $data->email,
            usesDirectory: $data->usesDirectory,
            password: $data->password,
            permissions: $data->permissions,
        );
    }

    protected function passwordIsRequired(): bool
    {
        return false;
    }

    private function target(): User
    {
        $target = $this->route('user');

        return $target instanceof User ? $target : new User();
    }
}
