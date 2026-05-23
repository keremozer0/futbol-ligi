<?php

namespace App\Services;

use App\Repositories\FootballMatchRepositoryInterface;
use App\Repositories\TeamRepositoryInterface;

class LeagueTableService implements LeagueTableServiceInterface
{
    public function __construct(
        private TeamRepositoryInterface $teamRepository,
        private FootballMatchRepositoryInterface $matchRepository
    ) {}

    public function calculate(): array
    {
        $teams = $this->teamRepository->all();
        $table = [];

        // Her takım için boş istatistik başlat
        foreach ($teams as $team) {
            $table[$team->id] = [
                'team_id' => $team->id,
                'name' => $team->name,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goal_difference' => 0,
                'points' => 0,
            ];
        }

        // Tüm oynanmış maçları çek
        $matches = $this->matchRepository->getPlayed();

        foreach ($matches as $match) {
            $home = &$table[$match->home_team_id];
            $away = &$table[$match->away_team_id];

            $home['played']++;
            $away['played']++;

            $home['goals_for'] += $match->home_score;
            $home['goals_against'] += $match->away_score;
            $away['goals_for'] += $match->away_score;
            $away['goals_against'] += $match->home_score;

            if ($match->home_score > $match->away_score) {
                $home['won']++;
                $home['points'] += 3;
                $away['lost']++;
            } elseif ($match->home_score < $match->away_score) {
                $away['won']++;
                $away['points'] += 3;
                $home['lost']++;
            } else {
                $home['drawn']++;
                $away['drawn']++;
                $home['points']++;
                $away['points']++;
            }
        }

        // Gol farkını hesapla
        foreach ($table as &$row) {
            $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];
        }
        unset($row);

        // Premier League sıralama: puan > gol farkı > atılan gol
        $tableArray = array_values($table);
        usort($tableArray, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] - $a['points'];
            }
            if ($a['goal_difference'] !== $b['goal_difference']) {
                return $b['goal_difference'] - $a['goal_difference'];
            }

            return $b['goals_for'] - $a['goals_for'];
        });

        return $tableArray;
    }
}
