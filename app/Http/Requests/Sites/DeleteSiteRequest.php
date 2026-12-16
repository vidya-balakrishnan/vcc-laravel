<?php

declare(strict_types=1);

namespace App\Http\Requests\Sites;

use App\Models\Site;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Deleting a site is irreversible, so the site number must be typed to confirm.
 */
final class DeleteSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('delete', $this->site());

        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['confirm' => ['required', 'string', 'in:' . $this->site()->siteNum]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['confirm.in' => 'Type the site number exactly to confirm.', 'confirm.required' => 'Type the site number to confirm.'];
    }

    private function site(): Site
    {
        $site = $this->route('site');

        return $site instanceof Site ? $site : new Site();
    }
}
