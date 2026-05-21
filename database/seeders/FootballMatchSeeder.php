<?php

namespace Database\Seeders;

use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Seeder;

class FootballMatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teams = Team::all();
        $teamIds = $teams->pluck('id')->toArray();

        // İlk yarı fikstürü (1-3. hafta)
        $firstHalf = [
            // Hafta 1
            ['week' => 1, 'home' => $teamIds[0], 'away' => $teamIds[1]],
            ['week' => 1, 'home' => $teamIds[2], 'away' => $teamIds[3]],
            // Hafta 2
            ['week' => 2, 'home' => $teamIds[0], 'away' => $teamIds[2]],
            ['week' => 2, 'home' => $teamIds[1], 'away' => $teamIds[3]],
            // Hafta 3
            ['week' => 3, 'home' => $teamIds[0], 'away' => $teamIds[3]],
            ['week' => 3, 'home' => $teamIds[1], 'away' => $teamIds[2]],
        ];

        // İkinci yarı — aynı eşleşmeler, ev sahibi-deplasman terslenmiş
        $secondHalf = [];
        foreach ($firstHalf as $match) {
            $secondHalf[] = [
                'week' => $match['week'] + 3,
                'home' => $match['away'],
                'away' => $match['home'],
            ];
        }

        $allMatches = array_merge($firstHalf, $secondHalf);

        foreach ($allMatches as $match) {
            FootballMatch::create([
                'week' => $match['week'],
                'home_team_id' => $match['home'],
                'away_team_id' => $match['away'],
                'home_score' => null,
                'away_score' => null,
                'played' => false,
            ]);
        }

    }
}
