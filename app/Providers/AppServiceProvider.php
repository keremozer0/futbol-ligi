<?php

namespace App\Providers;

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
            \App\Repositories\TeamRepositoryInterface::class,
            \App\Repositories\TeamRepository::class
        );

        $this->app->bind(
            \App\Repositories\FootballMatchRepositoryInterface::class,
            \App\Repositories\FootballMatchRepository::class
        );

        // Services
        $this->app->bind(
            \App\Services\TeamServiceInterface::class,
            \App\Services\TeamService::class
        );

        $this->app->bind(
            \App\Services\FootballMatchServiceInterface::class,
            \App\Services\FootballMatchService::class
        );

        $this->app->bind(
            \App\Services\SimulationServiceInterface::class,
            \App\Services\SimulationService::class
        );

        $this->app->bind(
            \App\Services\LeagueTableServiceInterface::class,
            \App\Services\LeagueTableService::class
        );

        $this->app->bind(
            \App\Services\PredictionServiceInterface::class,
            \App\Services\PredictionService::class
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