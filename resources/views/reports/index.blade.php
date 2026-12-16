<x-layouts.app title="Reports">
    <x-ui.page-header title="Reports" description="Call-center reports run in Pentaho." />

    <div class="card max-w-2xl p-6">
        @if ($configured)
            <div class="flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon name="chart" class="size-6" /></span>
                <div>
                    <h2 class="font-semibold text-slate-900">Open your reports</h2>
                    <p class="mt-1 text-sm text-slate-500">Pentaho opens in a new tab and signs you in with your portal account.</p>
                    <form method="POST" action="{{ route('reports.open') }}" target="_blank" class="mt-5">
                        @csrf
                        <x-ui.button type="submit" icon="external">Open reports</x-ui.button>
                    </form>
                </div>
            </div>
        @else
            @include('calls.unavailable', ['message' => 'Reporting is not set up on this server yet. Please contact support.'])
        @endif
    </div>
</x-layouts.app>
