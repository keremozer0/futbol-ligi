<?php

namespace App\Services;

interface TeamServiceInterface
{
    public function getAll();

    public function find(int $id);
}
