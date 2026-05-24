<?php

namespace App\Repositories;

use App\Models\FootballMatch;

interface FootballMatchRepositoryInterface
{
    public function all();

    public function getByWeek(int $week);

    public function getUnplayed();

    public function getPlayed();

    public function find(int $id);

    public function create(array $data): FootballMatch;

    public function save(FootballMatch $match): void;

    public function deleteAll(): void;
}
