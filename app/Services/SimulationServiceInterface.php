<?php

namespace App\Services;

interface SimulationServiceInterface
{
    public function simulateMatch(\App\Models\FootballMatch $match): void;

    public function simulateWeek(int $week): array;

    public function simulateAll(): array;

    public function resetLeague(): void;
}