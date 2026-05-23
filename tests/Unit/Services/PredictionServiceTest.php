<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Services\LeagueTableServiceInterface;
use App\Services\PredictionService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class PredictionServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function tableRow(int $id, string $name, int $points = 0, int $gd = 0, int $gf = 0): array
    {
        return [
            'team_id' => $id,
            'name' => $name,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'goals_for' => $gf,
            'goals_against' => 0,
            'goal_difference' => $gd,
            'points' => $points,
        ];
    }

    private function team(int $id, string $name, int $strength): Team
    {
        $team = new Team(['name' => $name, 'strength' => $strength]);
        $team->id = $id;

        return $team;
    }

    private function unplayedMatch(int $homeId, int $awayId, Team $home, Team $away): FootballMatch
    {
        $match = new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'played' => false,
        ]);
        $match->setRelation('homeTeam', $home);
        $match->setRelation('awayTeam', $away);

        return $match;
    }

    private function rowFor(array $result, int $teamId): array
    {
        foreach ($result as $row) {
            if ($row['team_id'] === $teamId) {
                return $row;
            }
        }

        $this->fail("Sonuçta {$teamId} id'li takım yok");
    }

    public function test_current_leader_is_certain_champion_when_no_matches_left(): void
    {
        $leagueTable = Mockery::mock(LeagueTableServiceInterface::class);
        $leagueTable->shouldReceive('calculate')->andReturn([
            $this->tableRow(1, 'Alpha', 9, 5, 8),
            $this->tableRow(2, 'Beta', 3, -2, 2),
        ]);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getUnplayed')->andReturn(collect([]));

        $service = new PredictionService($leagueTable, $matchRepo);
        $result = $service->calculate();

        $this->assertCount(2, $result);
        $this->assertSame(100.0, $this->rowFor($result, 1)['championship_chance']);
        $this->assertSame(0.0, $this->rowFor($result, 2)['championship_chance']);
    }

    public function test_chances_sum_to_hundred_and_are_sorted_when_matches_remain(): void
    {
        $leagueTable = Mockery::mock(LeagueTableServiceInterface::class);
        $leagueTable->shouldReceive('calculate')->andReturn([
            $this->tableRow(1, 'Alpha'),
            $this->tableRow(2, 'Beta'),
        ]);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getUnplayed')->andReturn(collect([
            $this->unplayedMatch(1, 2, $this->team(1, 'Alpha', 80), $this->team(2, 'Beta', 50)),
        ]));

        $service = new PredictionService($leagueTable, $matchRepo);
        $result = $service->calculate(50);

        $this->assertCount(2, $result);

        $total = array_sum(array_column($result, 'championship_chance'));
        $this->assertGreaterThan(99, $total);
        $this->assertLessThan(101, $total);

        // Azalan sırada
        $this->assertGreaterThanOrEqual(
            $result[1]['championship_chance'],
            $result[0]['championship_chance']
        );

        // Her satırda beklenen anahtarlar var
        foreach ($result as $row) {
            $this->assertArrayHasKey('team_id', $row);
            $this->assertArrayHasKey('name', $row);
            $this->assertArrayHasKey('championship_chance', $row);
        }
    }
}
