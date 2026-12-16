{{-- A module card on the dashboard. Expects $item from App\Http\Navigation. --}}
<a href="{{ route($item['route']) }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
    <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon :name="$item['icon']" /></span>
    <h3 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">{{ $item['label'] }}</h3>
    <p class="mt-1 text-sm text-slate-500">{{ $item['description'] }}</p>
</a>
