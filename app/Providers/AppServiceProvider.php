<?php

namespace App\Providers;

use App\Repositories\FootballMatchRepository;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Repositories\TeamRepository;
use App\Repositories\TeamRepositoryInterface;
use App\Services\FixtureService;
use App\Services\FixtureServiceInterface;
use App\Services\FootballMatchService;
use App\Services\FootballMatchServiceInterface;
use App\Services\LeagueTableService;
use App\Services\LeagueTableServiceInterface;
use App\Services\PredictionService;
use App\Services\PredictionServiceInterface;
use App\Services\SimulationService;
use App\Services\SimulationServiceInterface;
use App\Services\TeamService;
use App\Services\TeamServiceInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repositories
        $this->app->bind(
            TeamRepositoryInterface::class,
            TeamRepository::class
        );

        $this->app->bind(
            FootballMatchRepositoryInterface::class,
            FootballMatchRepository::class
        );

        // Services
        $this->app->bind(
            TeamServiceInterface::class,
            TeamService::class
        );

        $this->app->bind(
            FootballMatchServiceInterface::class,
            FootballMatchService::class
        );

        $this->app->bind(
            SimulationServiceInterface::class,
            SimulationService::class
        );

        $this->app->bind(
            LeagueTableServiceInterface::class,
            LeagueTableService::class
        );

        $this->app->bind(
            PredictionServiceInterface::class,
            PredictionService::class
        );

        $this->app->bind(
            FixtureServiceInterface::class,
            FixtureService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
