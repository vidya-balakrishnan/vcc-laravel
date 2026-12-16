{{-- Sticky Cancel / Save bar. Expects $cancel (url) and $editing (bool); optional $createLabel. --}}
<div class="sticky bottom-0 -mx-4 mt-6 flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50/90 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-10 lg:px-10">
    <x-ui.button variant="secondary" :href="$cancel">Cancel</x-ui.button>
    <x-ui.button type="submit" icon="check" :loading="$editing ? 'Saving…' : 'Creating…'">{{ $editing ? 'Save changes' : ($createLabel ?? 'Create') }}</x-ui.button>
</div>
