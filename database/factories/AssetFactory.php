<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_tag' => strtoupper(fake()->unique()->bothify('IT-###??')),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['laptop', 'projector', 'monitor', 'camera']),
            'status' => 'available',
        ];
    }
}