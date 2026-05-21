<?php

namespace App\Repositories;

use App\Models\Team;

class TeamRepository implements TeamRepositoryInterface
{
    public function all()
    {
        return Team::all();
    }

    public function find(int $id)
    {
        return Team::find($id);
    }

    public function create(array $data)
    {
        return Team::create($data);
    }
}
