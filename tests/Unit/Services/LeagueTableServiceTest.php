<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Repositories\TeamRepositoryInterface;
use App\Services\LeagueTableService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class LeagueTableServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function team(int $id, string $name): Team
    {
        $team = new Team(['name' => $name]);
        $team->id = $id;

        return $team;
    }

    private function makeMatch(int $homeId, int $awayId, int $homeScore, int $awayScore): FootballMatch
    {
        return new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'played' => true,
        ]);
    }

    private function makeService($teams, $matches): LeagueTableService
    {
        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('all')->andReturn(collect($teams));

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getPlayed')->andReturn(collect($matches));

        return new LeagueTableService($teamRepo, $matchRepo);
    }

    private function rowFor(array $table, int $teamId): array
    {
        foreach ($table as $row) {
            if ($row['team_id'] === $teamId) {
                return $row;
            }
        }

        $this->fail("Tabloda {$teamId} id'li takım yok");
    }

    public function test_no_matches_means_all_teams_zeroed(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            []
        );

        $table = $service->calculate();

        $this->assertCount(2, $table);
        foreach ($table as $row) {
            $this->assertSame(0, $row['played']);
            $this->assertSame(0, $row['points']);
            $this->assertSame(0, $row['goal_difference']);
        }
    }

    public function test_win_awards_three_points_loss_zero(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            [$this->makeMatch(1, 2, 2, 0)]
        );

        $table = $service->calculate();
        $winner = $this->rowFor($table, 1);
        $loser = $this->rowFor($table, 2);

        $this->assertSame(1, $winner['played']);
        $this->assertSame(1, $winner['won']);
        $this->assertSame(0, $winner['lost']);
        $this->assertSame(3, $winner['points']);
        $this->assertSame(2, $winner['goals_for']);
        $this->assertSame(0, $winner['goals_against']);
        $this->assertSame(2, $winner['goal_difference']);

        $this->assertSame(1, $loser['lost']);
        $this->assertSame(0, $loser['points']);
        $this->assertSame(-2, $loser['goal_difference']);
    }

    public function test_draw_awards_one_point_each(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            [$this->makeMatch(1, 2, 1, 1)]
        );

        $table = $service->calculate();

        $this->assertSame(1, $this->rowFor($table, 1)['drawn']);
        $this->assertSame(1, $this->rowFor($table, 1)['points']);
        $this->assertSame(1, $this->rowFor($table, 2)['drawn']);
        $this->assertSame(1, $this->rowFor($table, 2)['points']);
    }

    public function test_orders_by_goal_difference_when_points_equal(): void
    {
        // A ve B eşit puan (3), A daha iyi averaj
        $service = $this->makeService(
            [$this->team(1, 'A'), $this->team(2, 'B'), $this->team(3, 'C')],
            [
                $this->makeMatch(1, 3, 3, 0), // A 3-0 C  -> A: 3p, GD+3
                $this->makeMatch(2, 3, 1, 0), // B 1-0 C  -> B: 3p, GD+1
            ]
        );

        $table = $service->calculate();

        $this->assertSame(1, $table[0]['team_id']); // A
        $this->assertSame(2, $table[1]['team_id']); // B
        $this->assertSame(3, $table[2]['team_id']); // C
    }

    public function test_orders_by_goals_for_when_points_and_gd_equal(): void
    {
        // A ve B eşit puan (3) ve eşit averaj (+1); A daha çok gol atmış
        $service = $this->makeService(
            [$this->team(1, 'A'), $this->team(2, 'B'), $this->team(3, 'C'), $this->team(4, 'D')],
            [
                $this->makeMatch(1, 3, 2, 1), // A 2-1 C -> A: 3p, GD+1, GF2
                $this->makeMatch(2, 4, 1, 0), // B 1-0 D -> B: 3p, GD+1, GF1
            ]
        );

        $table = $service->calculate();

        $this->assertSame(1, $table[0]['team_id']); // A (daha çok atılan gol)
        $this->assertSame(2, $table[1]['team_id']); // B
    }
}
