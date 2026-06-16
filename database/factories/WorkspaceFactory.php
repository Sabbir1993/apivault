<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WorkspaceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => \App\Models\Team::factory(),
            'name' => $this->faker->word,
            'description' => $this->faker->sentence,
            'visibility' => 'private',
        ];
    }
}
