<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FixtureServiceInterface;
use App\Services\FootballMatchServiceInterface;
use App\Services\SimulationServiceInterface;

class FootballMatchController extends Controller
{
    public function __construct(
        private FootballMatchServiceInterface $matchService,
        private SimulationServiceInterface $simulationService,
        private FixtureServiceInterface $fixtureService
    ) {}

    public function index()
    {
        return response()->json($this->matchService->getAll());
    }

    public function byWeek(int $week)
    {
        return response()->json($this->matchService->getByWeek($week));
    }

    public function playWeek(int $week)
    {
        $playedMatches = $this->simulationService->simulateWeek($week);

        return response()->json([
            'week' => $week,
            'matches' => $playedMatches,
        ]);
    }

    public function playAll()
    {
        return response()->json($this->simulationService->simulateAll());
    }

    public function reset()
    {
        $this->fixtureService->generateFixture();

        return response()->json(['message' => 'Lig sıfırlandı, yeni fikstür oluşturuldu']);
    }
}
