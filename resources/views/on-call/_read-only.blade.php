{{-- On-call pages change live OpenAnswer data; explain when changes are switched off. --}}
@unless (config('vcc.on_call.write_enabled'))
    <x-ui.alert type="warning" class="mb-6">On-call lists are read-only on this server: you can look around, but saving and deleting are switched off.</x-ui.alert>
@endunless
@error('on_call')
    <x-ui.alert type="error" class="mb-6">{{ $message }}</x-ui.alert>
@enderror
