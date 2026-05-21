<?php

namespace App\Services;

use App\Models\FootballMatch;

interface SimulationServiceInterface
{
    public function simulateMatch(FootballMatch $match): void;

    public function simulateWeek(int $week): array;

    public function simulateAll(): array;

    public function resetLeague(): void;
}
