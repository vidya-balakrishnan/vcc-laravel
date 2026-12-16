<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" class="field-input" @error($name) aria-invalid="true" @enderror>
        @foreach ($times as $time => $text)
            <option value="{{ $time }}" @selected($value === $time)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
</div>
