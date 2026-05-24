<?php

namespace App\Repositories;

use App\Models\FootballMatch;

class FootballMatchRepository implements FootballMatchRepositoryInterface
{
    public function all()
    {
        return FootballMatch::with(['homeTeam', 'awayTeam'])->orderBy('week')->get();
    }

    public function getByWeek(int $week)
    {
        return FootballMatch::with(['homeTeam', 'awayTeam'])
            ->where('week', $week)
            ->get();
    }

    public function getUnplayed()
    {
        return FootballMatch::with(['homeTeam', 'awayTeam'])
            ->where('played', false)
            ->orderBy('week')
            ->get();
    }

    public function find(int $id)
    {
        return FootballMatch::with(['homeTeam', 'awayTeam'])->find($id);
    }

    public function getPlayed()
    {
        return FootballMatch::where('played', true)->get();
    }

    public function create(array $data): FootballMatch
    {
        return FootballMatch::create($data);
    }

    public function save(FootballMatch $match): void
    {
        $match->save();
    }

    public function deleteAll(): void
    {
        FootballMatch::query()->delete();
    }
}
