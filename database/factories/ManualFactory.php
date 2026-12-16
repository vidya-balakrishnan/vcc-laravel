<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Manuals\ManualAudience;
use App\Models\Manual;
use App\Models\ManualCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manual>
 */
class ManualFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(rtrim(fake()->unique()->sentence(3, false), '.'));

        return [
            'name' => $name,
            'description' => fake()->sentence(),
            'fileName' => str_replace(' ', '_', $name) . '.pdf',
            'type' => ManualAudience::Internal,
            'category' => ManualCategory::factory(),
        ];
    }
}
