<?php

namespace App\Services;

use App\Repositories\FootballMatchRepositoryInterface;

class PredictionService implements PredictionServiceInterface
{
    public function __construct(
        private LeagueTableServiceInterface $leagueTableService,
        private FootballMatchRepositoryInterface $matchRepository
    ) {}

    public function calculate(int $iterations = 1000): array
    {
        // Mevcut tabloyu ve oynanmamış maçları al
        $currentTable = $this->leagueTableService->calculate();
        $unplayedMatches = $this->matchRepository->getUnplayed();

        // Eğer hiç maç kalmadıysa, mevcut şampiyon %100
        if ($unplayedMatches->isEmpty()) {
            $result = [];
            $champion = $currentTable[0];
            foreach ($currentTable as $row) {
                $result[] = [
                    'team_id' => $row['team_id'],
                    'name' => $row['name'],
                    'championship_chance' => $row['team_id'] === $champion['team_id'] ? 100.0 : 0.0,
                ];
            }

            return $result;
        }

        // Her takım için şampiyon sayacı
        $championCount = [];
        foreach ($currentTable as $row) {
            $championCount[$row['team_id']] = 0;
        }

        // 1000 kez simülasyon
        for ($i = 0; $i < $iterations; $i++) {
            $tempTable = $this->cloneTable($currentTable);

            foreach ($unplayedMatches as $match) {
                [$homeScore, $awayScore] = $this->simulateMatchScore(
                    $match->homeTeam->strength,
                    $match->awayTeam->strength
                );

                $this->updateTempTable($tempTable, $match->home_team_id, $match->away_team_id, $homeScore, $awayScore);
            }

            // Bu simülasyonun şampiyonunu bul
            usort($tempTable, function ($a, $b) {
                if ($a['points'] !== $b['points']) {
                    return $b['points'] - $a['points'];
                }
                if ($a['goal_difference'] !== $b['goal_difference']) {
                    return $b['goal_difference'] - $a['goal_difference'];
                }

                return $b['goals_for'] - $a['goals_for'];
            });

            $championId = $tempTable[0]['team_id'];
            $championCount[$championId]++;
        }

        // Sonuçları yüzdeye çevir
        $result = [];
        foreach ($currentTable as $row) {
            $result[] = [
                'team_id' => $row['team_id'],
                'name' => $row['name'],
                'championship_chance' => round(($championCount[$row['team_id']] / $iterations) * 100, 1),
            ];
        }

        // Yüzdeye göre sırala
        usort($result, fn ($a, $b) => $b['championship_chance'] <=> $a['championship_chance']);

        return $result;
    }

    private function simulateMatchScore(int $homeStrength, int $awayStrength): array
    {
        $effectiveHome = $homeStrength * 1.1;
        $effectiveAway = $awayStrength;

        $homeScore = $this->generateGoals($effectiveHome, $effectiveAway);
        $awayScore = $this->generateGoals($effectiveAway, $effectiveHome);

        return [$homeScore, $awayScore];
    }

    private function generateGoals(float $attackerStrength, float $defenderStrength): int
    {
        $ratio = $attackerStrength / ($attackerStrength + $defenderStrength);
        $expectedGoals = $ratio * 4;

        $goals = 0;
        for ($i = 0; $i < 5; $i++) {
            if (mt_rand(0, 100) / 100 < $expectedGoals / 5) {
                $goals++;
            }
        }

        return $goals;
    }

    private function cloneTable(array $table): array
    {
        return array_map(fn ($row) => $row, $table);
    }

    private function updateTempTable(array &$table, int $homeId, int $awayId, int $homeScore, int $awayScore): void
    {
        foreach ($table as &$row) {
            if ($row['team_id'] === $homeId) {
                $row['played']++;
                $row['goals_for'] += $homeScore;
                $row['goals_against'] += $awayScore;
                if ($homeScore > $awayScore) {
                    $row['won']++;
                    $row['points'] += 3;
                } elseif ($homeScore < $awayScore) {
                    $row['lost']++;
                } else {
                    $row['drawn']++;
                    $row['points']++;
                }
            } elseif ($row['team_id'] === $awayId) {
                $row['played']++;
                $row['goals_for'] += $awayScore;
                $row['goals_against'] += $homeScore;
                if ($awayScore > $homeScore) {
                    $row['won']++;
                    $row['points'] += 3;
                } elseif ($awayScore < $homeScore) {
                    $row['lost']++;
                } else {
                    $row['drawn']++;
                    $row['points']++;
                }
            }
            $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];
        }
        unset($row);
    }
}
