<x-layouts.app title="Minders">
    <x-ui.page-header title="Minders" description="Reminders that email people when messages wait too long, or on a schedule." />

    <div class="grid gap-4 sm:grid-cols-2">
        <a href="{{ route('minders.message.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon name="mail" /></span>
            <h2 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">Message minders</h2>
            <p class="mt-1 text-sm text-slate-500">Remind a contact when a message of a call type is not handled within a number of minutes.</p>
        </a>
        <a href="{{ route('minders.system.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon name="clock" /></span>
            <h2 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">System minders</h2>
            <p class="mt-1 text-sm text-slate-500">Scheduled email announcements for this site: once, hourly, daily, weekly or monthly.</p>
        </a>
    </div>
</x-layouts.app>
