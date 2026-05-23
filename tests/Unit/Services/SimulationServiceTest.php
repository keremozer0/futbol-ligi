<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Services\SimulationService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class SimulationServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function team(int $id, string $name, int $strength): Team
    {
        $team = new Team(['name' => $name, 'strength' => $strength]);
        $team->id = $id;

        return $team;
    }

    private function makeMatch(int $homeId, int $awayId, Team $home, Team $away, bool $played = false): FootballMatch
    {
        $match = new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'played' => $played,
        ]);
        $match->setRelation('homeTeam', $home);
        $match->setRelation('awayTeam', $away);

        return $match;
    }

    public function test_simulate_match_sets_scores_and_marks_played(): void
    {
        mt_srand(12345);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('save')->once();
        $service = new SimulationService($matchRepo);

        $match = $this->makeMatch(1, 2, $this->team(1, 'A', 80), $this->team(2, 'B', 60));
        $service->simulateMatch($match);

        $this->assertTrue($match->played);
        $this->assertIsInt($match->home_score);
        $this->assertIsInt($match->away_score);
        $this->assertGreaterThanOrEqual(0, $match->home_score);
        $this->assertLessThanOrEqual(5, $match->home_score);
        $this->assertGreaterThanOrEqual(0, $match->away_score);
        $this->assertLessThanOrEqual(5, $match->away_score);
    }

    public function test_strong_home_team_outscores_weak_away_over_many_runs(): void
    {
        mt_srand(2024);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('save');
        $service = new SimulationService($matchRepo);

        $homeTotal = 0;
        $awayTotal = 0;
        for ($i = 0; $i < 200; $i++) {
            $match = $this->makeMatch(1, 2, $this->team(1, 'A', 99), $this->team(2, 'B', 20));
            $service->simulateMatch($match);
            $homeTotal += $match->home_score;
            $awayTotal += $match->away_score;
        }

        $this->assertGreaterThan($awayTotal, $homeTotal);
    }

    public function test_simulate_week_only_plays_unplayed_matches(): void
    {
        $alreadyPlayed = $this->makeMatch(1, 2, $this->team(1, 'A', 80), $this->team(2, 'B', 70), played: true);
        $alreadyPlayed->home_score = 1;
        $alreadyPlayed->away_score = 0;

        $toPlay = $this->makeMatch(3, 4, $this->team(3, 'C', 80), $this->team(4, 'D', 70));

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getByWeek')->with(1)->andReturn(collect([$alreadyPlayed, $toPlay]));
        $matchRepo->shouldReceive('save')->once(); // sadece oynanmamış maç kaydedilir
        $service = new SimulationService($matchRepo);

        $result = $service->simulateWeek(1);

        $this->assertCount(1, $result);
        $this->assertSame($toPlay, $result[0]);
        $this->assertTrue($toPlay->played);
    }

    public function test_reset_league_delegates_to_repository(): void
    {
        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('resetAll')->once();
        $service = new SimulationService($matchRepo);

        $service->resetLeague();
    }
}
