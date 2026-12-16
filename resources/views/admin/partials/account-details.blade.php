{{-- Personal details section shared by every account form. Expects $user. --}}
<section class="card" aria-labelledby="details-heading">
    <div class="grid gap-6 p-6 md:grid-cols-3">
        <div>
            <h2 id="details-heading" class="font-semibold text-slate-900">Personal details</h2>
            <p class="mt-1 text-sm text-slate-500">How this person appears across the portal.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 md:col-span-2">
            <x-ui.field name="fname" label="First name" :value="old('fname', $user->fname)" autocomplete="given-name" maxlength="50" required />
            <x-ui.field name="lname" label="Last name" :value="old('lname', $user->lname)" autocomplete="family-name" maxlength="50" required />
            <x-ui.field name="email" type="email" label="Email" :value="old('email', $user->email)" autocomplete="email" maxlength="100" required class="sm:col-span-2" />
        </div>
    </div>
</section>
