<?php

namespace Database\Factories;

use App\Models\FootballMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FootballMatch>
 */
class FootballMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            
            'week' => fake()->numberBetween(1, 6),
            'home_team_id' => \App\Models\Team::inRandomOrder()->first()->id,
            'away_team_id' => \App\Models\Team::inRandomOrder()->first()->id,
            'home_score' => null,
            'away_score' => null,
            'played' => false,

            
        ];
    }
}
