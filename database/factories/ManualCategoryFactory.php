<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ManualCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManualCategory>
 */
class ManualCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['catName' => fake()->unique()->words(2, true), 'sort' => fake()->numberBetween(1, 50)];
    }
}
