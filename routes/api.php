<?php

use App\Http\Controllers\Api\FootballMatchController;
use App\Http\Controllers\Api\TeamController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/welcome', function () {
    return response()->json([
        'message' => 'Futbol Ligi API hazır!',
        'project' => 'Premier League Simülasyonu',
        'time' => now()->format('Y-m-d H:i:s'),
    ]);
});

Route::get('/teams', [TeamController::class, 'index']);
Route::get('/matches', [FootballMatchController::class, 'index']);
Route::get('/matches/week/{week}', [FootballMatchController::class, 'byWeek']);
Route::post('/matches/play/{week}', [FootballMatchController::class, 'playWeek']);
Route::post('/matches/play-all', [FootballMatchController::class, 'playAll']);
Route::post('/matches/reset', [FootballMatchController::class, 'reset']);
Route::get('/league-table', [TeamController::class, 'leagueTable']);
Route::get('/predictions', [TeamController::class, 'predictions']);
