<div class="flex items-center justify-between gap-3 px-5 py-3">
    <p class="text-sm text-slate-500">{{ count($employees) }} {{ Str::plural('employee', count($employees)) }}, in operator order</p>
    <x-ui.button size="sm" icon="user-plus" :href="route('on-call.employees.create', ['did' => $did->id])">Add employee</x-ui.button>
</div>
@if ($employees === [])
    <p class="border-t border-slate-100 px-5 py-10 text-center text-sm text-slate-500">No employees for this DID yet.</p>
@else
    <div class="overflow-x-auto border-t border-slate-100">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-2.5">Name</th>
                    <th scope="col" class="w-20 px-3 py-2.5">Sort</th>
                    <th scope="col" class="px-3 py-2.5">Special instructions</th>
                    <th scope="col" class="w-24 px-5 py-2.5"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($employees as $employee)
                    <tr class="align-top hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('on-call.employees.edit', $employee->id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $employee->name }}</a>
                            @if ($employee->gender !== \App\Domain\OnCall\Gender::NotSpecified)
                                <span class="ml-1 text-xs text-slate-400">{{ $employee->gender->label() }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 tabular-nums text-slate-600">{{ $employee->sort }}</td>
                        <td class="px-3 py-3 text-slate-600"><p class="line-clamp-2 whitespace-pre-line">{{ $employee->specialInstructions ?: '—' }}</p></td>
                        <td class="px-5 py-2">
                            <div class="flex justify-end gap-1">
                                <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('on-call.employees.edit', $employee->id)" aria-label="Edit {{ $employee->name }}" />
                                <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-emp-{{ $employee->id }}" aria-label="Remove {{ $employee->name }}" />
                            </div>
                            <x-ui.confirm-dialog :id="'delete-emp-' . $employee->id" title="Remove employee?" :action="route('on-call.employees.destroy', $employee->id)" confirm="Remove">
                                {{ $employee->name }} will no longer appear to operators or in on-call lists. The change is recorded in the account history.
                            </x-ui.confirm-dialog>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
