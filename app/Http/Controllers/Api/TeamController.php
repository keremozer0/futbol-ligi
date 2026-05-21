<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LeagueTableServiceInterface;
use App\Services\PredictionServiceInterface;
use App\Services\TeamServiceInterface;

class TeamController extends Controller
{
    public function __construct(
        private TeamServiceInterface $teamService,
        private LeagueTableServiceInterface $leagueTableService,
        private PredictionServiceInterface $predictionService
    ) {}

    public function index()
    {
        return response()->json($this->teamService->getAll());
    }

    public function leagueTable()
    {
        return response()->json($this->leagueTableService->calculate());
    }

    public function predictions()
    {
        return response()->json($this->predictionService->calculate());
    }
}
