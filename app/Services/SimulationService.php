<?php

namespace App\Services;

use App\Models\FootballMatch;
use App\Repositories\FootballMatchRepositoryInterface;

class SimulationService implements SimulationServiceInterface
{
    public function __construct(
        private FootballMatchRepositoryInterface $matchRepository
    ) {}

    public function simulateMatch(FootballMatch $match): void
    {
        $homeStrength = $match->homeTeam->strength;
        $awayStrength = $match->awayTeam->strength;

        // Ev sahibi avantajı: %10 ekstra güç
        $effectiveHome = $homeStrength * 1.1;
        $effectiveAway = $awayStrength;

        // Her takım için gol üret (rastgelelik + güç bazlı)
        $match->home_score = $this->generateGoals($effectiveHome, $effectiveAway);
        $match->away_score = $this->generateGoals($effectiveAway, $effectiveHome);
        $match->played = true;
        $match->save();
    }

    public function simulateWeek(int $week): array
    {
        $matches = $this->matchRepository->getByWeek($week);
        $playedMatches = [];

        foreach ($matches as $match) {
            if (! $match->played) {
                $this->simulateMatch($match);
                $playedMatches[] = $match->fresh(['homeTeam', 'awayTeam']);
            }
        }

        return $playedMatches;
    }

    public function simulateAll(): array
    {
        $allWeeks = [];
        for ($week = 1; $week <= 6; $week++) {
            $allWeeks[] = [
                'week' => $week,
                'matches' => $this->simulateWeek($week),
            ];
        }

        return $allWeeks;
    }

    public function resetLeague(): void
    {
        FootballMatch::query()->update([
            'home_score' => null,
            'away_score' => null,
            'played' => false,
        ]);
    }

    private function generateGoals(float $attackerStrength, float $defenderStrength): int
    {
        // Saldıran takımın gol potansiyeli
        $ratio = $attackerStrength / ($attackerStrength + $defenderStrength);

        // Beklenen gol sayısı (0-4 arası bir aralık)
        $expectedGoals = $ratio * 4;

        // Rastgelelik ekle (Poisson benzeri dağılım)
        $goals = 0;
        for ($i = 0; $i < 5; $i++) {
            if (mt_rand(0, 100) / 100 < $expectedGoals / 5) {
                $goals++;
            }
        }

        return $goals;
    }
}
