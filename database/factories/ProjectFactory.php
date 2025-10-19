<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph,
            'duration' => $this->faker->numberBetween(15, 90),
            'features' => json_encode(['ميزة 1', 'ميزة 2']),
            'rationale' => $this->faker->sentence,
        ];
    }
}
