<?php

namespace App\Repositories;

interface TeamRepositoryInterface
{
    public function all();

    public function find(int $id);

    public function create(array $data);
}
