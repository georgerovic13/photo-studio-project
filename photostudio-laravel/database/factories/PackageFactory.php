<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 2500, 20000),
            'duration_minutes' => fake()->randomElement([60, 90, 120, 180, 240]),
            'cover_image' => null,
            'is_active' => true,
            'is_archived' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'is_archived' => true,
            'is_active' => false,
        ]);
    }
}
