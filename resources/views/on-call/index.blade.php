<x-layouts.app title="On-Call">
    <x-ui.page-header title="On-Call" :description="'Employees, contacts and on-call lists for each DID · ' . $site->label()" />
    @include('on-call._read-only')
    @if ($error)
        <x-ui.alert type="error" class="mb-6">{{ $error }}</x-ui.alert>
    @endif

    @if (count($accounts) !== 1)
        <form method="GET" action="{{ route('on-call.index') }}" class="card mb-6 flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:p-5">
            <div class="flex-1">
                <label for="account" class="mb-1.5 block text-sm font-medium text-slate-700">Account</label>
                <select id="account" name="account" class="field-input" onchange="this.form.requestSubmit()">
                    <option value="">{{ $accounts === [] ? 'No accounts available' : 'Select an account…' }}</option>
                    @foreach ($accounts as $item)
                        <option value="{{ $item->id }}" @selected($account?->id === $item->id)>{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><x-ui.button type="submit">Show DIDs</x-ui.button></noscript>
        </form>
    @endif

    @if ($account)
        <div class="grid gap-6 xl:grid-cols-7">
            <section class="card h-fit overflow-hidden xl:col-span-2" aria-labelledby="dids-heading">
                <h2 id="dids-heading" class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">DIDs <span class="font-normal text-slate-500">· {{ $account->label() }}</span></h2>
                <ul class="max-h-[34rem] divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($dids as $item)
                        <li>
                            <a href="{{ route('on-call.index', ['account' => $account->id, 'did' => $item->id, 'tab' => $tab]) }}" @class(['flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-50', 'bg-brand-50/70' => $did?->id === $item->id]) @if ($did?->id === $item->id) aria-current="true" @endif>
                                <span class="font-medium text-slate-900">{{ $item->company ?: 'No description' }}</span>
                                <span class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $item->formattedNumber() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">This account has no active DIDs.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card overflow-hidden xl:col-span-5" aria-labelledby="did-heading">
                @if ($did)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 pt-4">
                        <h2 id="did-heading" class="pb-3 text-sm font-semibold text-slate-900">{{ $did->company ?: 'DID' }} <span class="font-mono text-xs font-normal text-slate-500">{{ $did->formattedNumber() }}</span></h2>
                        <nav class="-mb-px flex gap-1" aria-label="On-call sections">
                            @foreach (['employees' => ['Employees', 'users'], 'lists' => ['On-call lists', 'list']] as $key => [$label, $icon])
                                <a href="{{ route('on-call.index', ['account' => $account->id, 'did' => $did->id, 'tab' => $key]) }}" @class(['flex items-center gap-1.5 border-b-2 px-3 pb-3 text-sm font-medium transition', 'border-brand-600 text-brand-700' => $tab === $key, 'border-transparent text-slate-500 hover:text-slate-800' => $tab !== $key]) @if ($tab === $key) aria-current="page" @endif>
                                    <x-ui.icon :name="$icon" class="size-4" />{{ $label }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                    @include($tab === 'lists' ? 'on-call._lists' : 'on-call._employees')
                @else
                    <div class="flex flex-col items-center px-6 py-16 text-center">
                        <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="clock" class="size-6" /></span>
                        <h2 id="did-heading" class="mt-4 font-semibold text-slate-900">Choose a DID</h2>
                        <p class="mt-1 text-sm text-slate-500">Its employees and on-call lists will appear here.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif
</x-layouts.app>
