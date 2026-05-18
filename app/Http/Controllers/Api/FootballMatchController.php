<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Services\SimulationServiceInterface;

class FootballMatchController extends Controller
{
    public function __construct(
        private FootballMatchRepositoryInterface $matchRepository,
        private SimulationServiceInterface $simulationService
    ) {}

    public function index()
    {
        $matches = $this->matchRepository->all();
        return response()->json($matches);
    }

    public function byWeek(int $week)
    {
        $matches = $this->matchRepository->getByWeek($week);
        return response()->json($matches);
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
        $allWeeks = $this->simulationService->simulateAll();
        return response()->json($allWeeks);
    }

    public function reset()
    {
        $this->simulationService->resetLeague();
        return response()->json(['message' => 'Lig sıfırlandı']);
    }
}