<?php

namespace Database\Seeders;

use App\Models\Team;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teams = [
            ['name' => 'Chelsea',         'strength' => 90],
            ['name' => 'Arsenal',         'strength' => 80],
            ['name' => 'Manchester City', 'strength' => 85],
            ['name' => 'Liverpool',       'strength' => 75],
        ];

        foreach ($teams as $team) {
            Team::factory()->create($team);
        }
    }
}
