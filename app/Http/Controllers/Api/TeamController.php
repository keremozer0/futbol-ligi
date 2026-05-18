<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\TeamRepositoryInterface;
use App\Services\LeagueTableServiceInterface;
use App\Services\PredictionServiceInterface;

class TeamController extends Controller
{
    public function __construct(
        private TeamRepositoryInterface $teamRepository,
        private LeagueTableServiceInterface $leagueTableService,
        private PredictionServiceInterface $predictionService
    ) {}

    public function index()
    {
        return response()->json($this->teamRepository->all());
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