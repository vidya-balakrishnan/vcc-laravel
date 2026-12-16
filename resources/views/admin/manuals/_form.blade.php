@php
    $editing = $manual->exists;
    $selectedAudience = (int) old('type', $manual->type?->value);
@endphp
@include('admin.partials.form-errors')

<div class="space-y-6">
    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">Details</h2>
                <p class="mt-1 text-sm text-slate-500">Shown in the portal's manual list.</p>
            </div>
            <div class="space-y-5 md:col-span-2">
                <x-ui.field name="name" label="Title" :value="old('name', $manual->name)" maxlength="100" required />
                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="255" class="field-input" @error('description') aria-invalid="true" @enderror>{{ old('description', $manual->description) }}</textarea>
                    @error('description')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="category" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">Category <span class="text-rose-500" aria-hidden="true">*</span></label>
                    <select id="category" name="category" class="field-input" required @error('category') aria-invalid="true" @enderror>
                        @foreach ($categories as $category)
                            <option value="{{ $category->anID }}" @selected((int) old('category', $manual->category) === $category->anID)>{{ $category->catName }}</option>
                        @endforeach
                    </select>
                    @error('category')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">Audience</h2>
                <p class="mt-1 text-sm text-slate-500">Who can open this manual.</p>
            </div>
            <fieldset class="grid gap-3 sm:grid-cols-2 md:col-span-2">
                <legend class="sr-only">Audience</legend>
                @foreach ($audiences as $audience)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input type="radio" name="type" value="{{ $audience->value }}" class="mt-0.5 size-4 accent-brand-600" @checked($selectedAudience === $audience->value)>
                        <span>
                            <span class="block text-sm font-medium text-slate-900">{{ $audience->label() }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">{{ $audience->description() }}</span>
                        </span>
                    </label>
                @endforeach
                @error('type')<p class="text-xs font-medium text-rose-600 sm:col-span-2">{{ $message }}</p>@enderror
            </fieldset>
        </div>
    </section>

    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">PDF file</h2>
                <p class="mt-1 text-sm text-slate-500">PDF only, up to {{ \App\Http\Requests\Manuals\ManualRequest::MAX_KILOBYTES / 1024 }} MB.</p>
            </div>
            <div class="space-y-3 md:col-span-2">
                @if ($editing && $manual->fileName)
                    <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                        <span class="flex size-8 items-center justify-center rounded bg-rose-100 text-[10px] font-bold text-rose-600">PDF</span>
                        <span class="flex-1 truncate font-mono text-slate-700">{{ $manual->fileName }}</span>
                        <a href="{{ route('manuals.open', $manual) }}" target="_blank" rel="noopener" class="font-medium text-brand-700 hover:underline">Open</a>
                    </div>
                @endif
                <label for="docFile" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 px-6 py-8 text-center transition hover:border-brand-400 hover:bg-brand-50/40 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                    <x-ui.icon name="book" class="size-8 text-slate-400" />
                    <span class="mt-2 text-sm font-medium text-slate-700" data-file-label>{{ $editing ? 'Choose a new PDF to replace the current file' : 'Choose a PDF to upload' }}</span>
                    <span class="mt-1 text-xs text-slate-500">or drop it here</span>
                    <input id="docFile" name="docFile" type="file" accept="application/pdf,.pdf" class="sr-only" @if (! $editing) required @endif
                        onchange="this.closest('label').querySelector('[data-file-label]').textContent = this.files[0]?.name ?? ''">
                </label>
                @error('docFile')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>
</div>

@include('admin.partials.form-actions', ['cancel' => route('admin.manuals.index'), 'editing' => $editing, 'createLabel' => 'Upload manual'])
