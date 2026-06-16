<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'collection_id' => \App\Models\Collection::factory(),
            'name' => $this->faker->words(3, true),
            'method' => 'GET',
            'url' => $this->faker->url,
            'headers' => [],
            'params' => [],
            'body' => null,
        ];
    }
}
