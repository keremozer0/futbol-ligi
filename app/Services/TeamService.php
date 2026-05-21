<?php

namespace App\Services;

use App\Repositories\TeamRepositoryInterface;

class TeamService implements TeamServiceInterface
{
    public function __construct(
        private TeamRepositoryInterface $teamRepository
    ) {}

    public function getAll()
    {
        return $this->teamRepository->all();
    }

    public function find(int $id)
    {
        return $this->teamRepository->find($id);
    }
}
