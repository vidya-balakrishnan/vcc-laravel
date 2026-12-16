{{-- Minders change live vcc_minders data; explain when changes are switched off. --}}
@unless (config('vcc.minders.write_enabled'))
    <x-ui.alert type="warning" class="mb-6">Minders are read-only on this server: you can look around, but saving and deleting are switched off.</x-ui.alert>
@endunless
@error('minders')
    <x-ui.alert type="error" class="mb-6">{{ $message }}</x-ui.alert>
@enderror
