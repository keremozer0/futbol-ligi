<?php

namespace Tests\Unit\Models;

use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class FootballMatchTest extends TestCase
{
    public function test_played_is_cast_to_boolean(): void
    {
        $match = new FootballMatch(['played' => 1]);
        $this->assertIsBool($match->played);
        $this->assertTrue($match->played);

        $match->played = 0;
        $this->assertFalse($match->played);
    }

    public function test_fillable_attributes(): void
    {
        $match = new FootballMatch;

        $this->assertEqualsCanonicalizing(
            ['week', 'home_team_id', 'away_team_id', 'home_score', 'away_score', 'played'],
            $match->getFillable()
        );
    }

    public function test_home_team_relationship(): void
    {
        $relation = (new FootballMatch)->homeTeam();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame('home_team_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(Team::class, $relation->getRelated());
    }

    public function test_away_team_relationship(): void
    {
        $relation = (new FootballMatch)->awayTeam();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame('away_team_id', $relation->getForeignKeyName());
        $this->assertInstanceOf(Team::class, $relation->getRelated());
    }
}
