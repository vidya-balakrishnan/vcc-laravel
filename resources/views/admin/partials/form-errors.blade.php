@if ($errors->any())
    <x-ui.alert type="error" class="mb-6">
        <p class="font-medium">Please fix the {{ $errors->count() === 1 ? 'highlighted field' : $errors->count() . ' highlighted fields' }}.</p>
    </x-ui.alert>
@endif
