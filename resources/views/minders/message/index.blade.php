<x-layouts.app title="Message minders">
    <x-ui.page-header title="Message minders" :description="'Email a contact when a message waits too long · ' . $site->label()" :back="['url' => route('minders.index'), 'label' => 'Minders']" />
    @include('minders._read-only')
    @if ($error)
        <x-ui.alert type="error" class="mb-6">{{ $error }}</x-ui.alert>
    @endif

    <form method="GET" action="{{ route('minders.message.index') }}" class="card mb-6 flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:p-5">
        <div class="flex-1">
            <label for="account" class="mb-1.5 block text-sm font-medium text-slate-700">Account</label>
            <select id="account" name="account" class="field-input" onchange="this.form.requestSubmit()">
                <option value="">Select an account…</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected($accountId === $account->id)>{{ $account->label() }}</option>
                @endforeach
            </select>
        </div>
        <noscript><x-ui.button type="submit">Show DIDs</x-ui.button></noscript>
    </form>

    @if ($accountId > 0)
        <div class="grid gap-6 lg:grid-cols-5">
            <section class="card h-fit overflow-hidden lg:col-span-2" aria-labelledby="dids-heading">
                <h2 id="dids-heading" class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">DIDs</h2>
                <ul class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($dids as $item)
                        <li>
                            <a href="{{ route('minders.message.index', ['account' => $accountId, 'did' => $item->id]) }}" @class(['flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-50', 'bg-brand-50/70' => $did?->id === $item->id]) @if ($did?->id === $item->id) aria-current="true" @endif>
                                <span class="font-medium text-slate-900">{{ $item->company ?: 'No description' }}</span>
                                <span class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $item->formattedNumber() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">This account has no active DIDs.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card overflow-hidden lg:col-span-3" aria-labelledby="minders-heading">
                @if ($did)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                        <h2 id="minders-heading" class="text-sm font-semibold text-slate-900">{{ $did->company }} <span class="font-mono text-xs font-normal text-slate-500">{{ $did->formattedNumber() }}</span></h2>
                        <x-ui.button size="sm" icon="plus" :href="route('minders.message.create', ['did' => $did->id])">Add minder</x-ui.button>
                    </div>
                    @if ($minders === [])
                        <p class="px-5 py-10 text-center text-sm text-slate-500">No minders for this DID yet.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($minders as $minder)
                                <li class="flex items-center gap-4 px-5 py-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-slate-900">{{ $minder->callType }}</p>
                                        <p class="text-sm text-slate-600">{{ $minder->contactName }} <span class="text-slate-400">· {{ $minder->contactDetail }}</span></p>
                                    </div>
                                    <x-ui.badge color="amber">{{ $minder->minutes }} min</x-ui.badge>
                                    <div class="flex items-center gap-1">
                                        <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('minders.message.edit', $minder->id)" aria-label="Edit minder for {{ $minder->callType }}" />
                                        <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-mm-{{ $minder->id }}" aria-label="Delete minder for {{ $minder->callType }}" />
                                        <x-ui.confirm-dialog :id="'delete-mm-' . $minder->id" title="Delete minder?" :action="route('minders.message.destroy', $minder->id)">
                                            {{ $minder->contactName }} will no longer be reminded about “{{ $minder->callType }}” messages.
                                        </x-ui.confirm-dialog>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <div class="flex flex-col items-center px-6 py-16 text-center">
                        <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="mail" class="size-6" /></span>
                        <h2 id="minders-heading" class="mt-4 font-semibold text-slate-900">Choose a DID</h2>
                        <p class="mt-1 text-sm text-slate-500">Its message minders will appear here.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif
</x-layouts.app>
