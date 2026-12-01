<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'category' => fake()->randomElement(['Shoot Time', 'Digital & Retouching', 'Prints & Keepsakes', 'Styling & Glam']),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 200, 4000),
            'duration_minutes' => fake()->randomElement([0, 0, 30, 45, 60]),
            'max_quantity' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
