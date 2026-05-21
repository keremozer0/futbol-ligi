<?php

namespace App\Services;

interface FootballMatchServiceInterface
{
    public function getAll();

    public function getByWeek(int $week);

    public function getUnplayed();
}
