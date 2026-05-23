<?php

namespace Tests\Unit\Models;

use App\Models\Team;
use Tests\TestCase;

class TeamTest extends TestCase
{
    public function test_fillable_attributes(): void
    {
        $team = new Team;

        $this->assertEqualsCanonicalizing(
            ['name', 'strength'],
            $team->getFillable()
        );
    }
}
