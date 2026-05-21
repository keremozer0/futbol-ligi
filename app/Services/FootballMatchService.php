<?php

namespace App\Services;

use App\Repositories\FootballMatchRepositoryInterface;

class FootballMatchService implements FootballMatchServiceInterface
{
    public function __construct(
        private FootballMatchRepositoryInterface $matchRepository
    ) {}

    public function getAll()
    {
        return $this->matchRepository->all();
    }

    public function getByWeek(int $week)
    {
        return $this->matchRepository->getByWeek($week);
    }

    public function getUnplayed()
    {
        return $this->matchRepository->getUnplayed();
    }
}
