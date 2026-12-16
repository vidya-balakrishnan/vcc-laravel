<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siteNum' => fake()->unique()->numerify('0##'),
            'siteName' => fake()->city(),
            'status' => 1,
            'tz' => 'US/Eastern',
        ];
    }
}
