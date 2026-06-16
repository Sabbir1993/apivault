<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CollectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => \App\Models\Workspace::factory(),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence,
        ];
    }
}
