<?php

declare(strict_types=1);

namespace App\Http\Requests\Sites;

use App\Application\DTOs\SiteData;
use App\Models\Site;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Create and edit form of a site (.NET AddSite / EditSite). All connection fields
 * are required, as the .NET form demanded; passwords may be left blank when editing.
 */
final class SiteRequest extends FormRequest
{
    /** Plain columns managed by this form => max length. */
    private const array TEXT_FIELDS = [
        'siteName' => 100,
        'xcallyReplicationDatabase' => 50,
        'xcallyServer' => 50,
        'xcallyDatabase' => 50,
        'xcallyUser' => 50,
        'oaReplicationDatabase' => 50,
        'oaServer' => 50,
        'oaDatabase' => 50,
        'oaUser' => 50,
        'savccReplicationDatabase' => 50,
        'slaveName' => 50,
    ];

    public function authorize(): bool
    {
        $this->site() === null ? Gate::authorize('create', Site::class) : Gate::authorize('update', $this->site());

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $passwordRules = [$this->site() === null ? 'required' : 'nullable', 'string', 'max:150'];

        $rules = [
            'siteNum' => ['required', 'regex:/^\d{3}$/', Rule::unique('sites', 'siteNum')->ignore($this->site()?->id)],
            'isMotion' => ['boolean'],
            'xcallyURL' => ['required', 'url:http,https', 'max:250'],
            'xcallyURL2' => ['required', 'url:http,https', 'max:250'],
            'xcallyPass' => $passwordRules,
            'oaPass' => $passwordRules,
        ];

        foreach (self::TEXT_FIELDS as $field => $max) {
            $rules[$field] = ['required', 'string', "max:{$max}"];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'siteNum' => 'site number', 'siteName' => 'site name', 'isMotion' => 'Motion server',
            'xcallyReplicationDatabase' => 'XCally replication database', 'xcallyServer' => 'XCally server',
            'xcallyDatabase' => 'XCally database', 'xcallyUser' => 'XCally user', 'xcallyPass' => 'XCally password',
            'xcallyURL' => 'XCally URL', 'xcallyURL2' => 'recording URL',
            'oaReplicationDatabase' => 'OA replication database', 'oaServer' => 'OA server', 'oaDatabase' => 'OA database',
            'oaUser' => 'OA user', 'oaPass' => 'OA password',
            'savccReplicationDatabase' => 'SAVCC replication database', 'slaveName' => 'slave name',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['siteNum.regex' => 'The site number must be three digits, e.g. 099.'];
    }

    public function toData(): SiteData
    {
        $attributes = ['siteNum' => $this->string('siteNum')->value(), 'isMotion' => $this->boolean('isMotion')];

        foreach ([...array_keys(self::TEXT_FIELDS), 'xcallyURL', 'xcallyURL2'] as $field) {
            $attributes[$field] = $this->string($field)->value();
        }

        return new SiteData(
            attributes: $attributes,
            xcallyPassword: $this->filled('xcallyPass') ? $this->string('xcallyPass')->value() : null,
            oaPassword: $this->filled('oaPass') ? $this->string('oaPass')->value() : null,
        );
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach ([...array_keys(self::TEXT_FIELDS), 'siteNum', 'xcallyURL', 'xcallyURL2'] as $field) {
            $clean[$field] = $this->string($field)->trim()->value();
        }

        // Recording URLs must end with "/". A blank alternate URL means "same as the XCally URL" (.NET hint).
        foreach (['xcallyURL', 'xcallyURL2'] as $field) {
            if ($clean[$field] !== '' && ! str_ends_with($clean[$field], '/')) {
                $clean[$field] .= '/';
            }
        }

        if ($clean['xcallyURL2'] === '') {
            $clean['xcallyURL2'] = $clean['xcallyURL'];
        }

        $this->merge($clean);
    }

    private function site(): ?Site
    {
        $site = $this->route('site');

        return $site instanceof Site ? $site : null;
    }
}
