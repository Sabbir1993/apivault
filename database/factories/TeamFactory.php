<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => \App\Models\User::factory(),
            'name' => $this->faker->company,
            'slug' => $this->faker->slug,
        ];
    }
}
