<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Domain\Users\CallTypeSelection;
use App\Domain\Users\ClientPermission;
use App\Domain\Users\SiteAccount;
use App\Domain\Users\SiteAccountList;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation shared by the client account forms (Client Users and Multisite Clients):
 * site accounts, permissions, report roles and dispatch call types.
 */
abstract class ClientAccessRequest extends AccountRequest
{
    /** Characters that would break the legacy comma/pipe/colon-separated columns. */
    private const string NO_SEPARATORS = '/^[^,|:]+$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'pairs' => ['required', 'array', 'min:1', 'max:' . $this->maxPairs()],
            'pairs.*.site' => $this->siteRules(),
            'pairs.*.account' => ['required', 'string', 'max:50', 'regex:' . self::NO_SEPARATORS],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(ClientPermission::class)],
            'report_roles' => ['array'],
            'report_roles.*' => ['string', 'max:150', 'distinct', 'regex:/^[^|]+$/'],
            'call_types' => [
                $this->grants(ClientPermission::Dispatch) ? 'required' : 'nullable',
                'array',
            ],
            'call_types.*' => ['string', 'distinct', 'regex:/^[^:|,]+:\d+$/', $this->belongsToChosenAccount(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'pairs.required' => 'Add at least one account.',
            'pairs.*.account.regex' => 'Account numbers cannot contain commas, colons or pipes.',
            'call_types.required' => 'Choose at least one call type the client may dispatch.',
            'report_roles.*.regex' => 'Report names cannot contain a pipe.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->grants(ClientPermission::Recordings) && ! $this->grants(ClientPermission::CallLogs)) {
                    $validator->errors()->add('permissions', 'Recordings require access to call logs.');
                }
            },
        ];
    }

    /**
     * Rules for the site of each site/account pair.
     *
     * @return list<mixed>
     */
    protected function siteRules(): array
    {
        return ['required', 'integer', 'exists:sites,id'];
    }

    protected function maxPairs(): int
    {
        return 200;
    }

    /**
     * @return list<ClientPermission>
     */
    protected function permissions(): array
    {
        return array_values(array_filter(array_map(
            static fn(mixed $value): ?ClientPermission => is_string($value) ? ClientPermission::tryFrom($value) : null,
            $this->array('permissions'),
        )));
    }

    /**
     * @return list<string>
     */
    protected function reportRoles(): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn(mixed $role): string => is_string($role) ? trim($role) : '',
            $this->array('report_roles'),
        ))));
    }

    protected function callTypes(): CallTypeSelection
    {
        return CallTypeSelection::fromValues($this->array('call_types'));
    }

    protected function siteAccounts(): SiteAccountList
    {
        $pairs = [];

        foreach ($this->array('pairs') as $pair) {
            if (is_array($pair) && is_numeric($pair['site'] ?? null) && is_string($pair['account'] ?? null)) {
                $pairs[] = new SiteAccount((int) $pair['site'], trim($pair['account']));
            }
        }

        return new SiteAccountList($pairs);
    }

    private function grants(ClientPermission $permission): bool
    {
        return in_array($permission->value, $this->array('permissions'), true);
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private function belongsToChosenAccount(string $attribute, mixed $value, Closure $fail): void
    {
        $accounts = $this->siteAccounts()->accountNumbers();
        $selected = CallTypeSelection::fromValues([$value])->accountNumbers();

        if ($selected !== [] && ! in_array($selected[0], $accounts, true)) {
            $fail('This call type belongs to an account that is not selected.');
        }
    }
}
