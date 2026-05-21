<?php

namespace App\Repositories;

interface FootballMatchRepositoryInterface
{
    public function all();

    public function getByWeek(int $week);

    public function getUnplayed();

    public function find(int $id);
}
