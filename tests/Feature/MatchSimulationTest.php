<?php

namespace Tests\Feature;

use App\Models\FootballMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_matches_endpoint_returns_twelve_matches(): void
    {
        $response = $this->getJson('/api/matches');

        $response->assertStatus(200);
        $response->assertJsonCount(12);
    }

    public function test_play_week_updates_match_scores(): void
    {
        // Önce: 1. hafta maçlarının skoru null olmalı
        $beforeMatches = FootballMatch::where('week', 1)->get();
        foreach ($beforeMatches as $match) {
            $this->assertNull($match->home_score);
            $this->assertNull($match->away_score);
            $this->assertFalse($match->played);
        }

        // Eylem: 1. haftayı oynat
        $response = $this->postJson('/api/matches/play/1');
        $response->assertStatus(200);

        // Sonra: skorlar artık dolu olmalı
        $afterMatches = FootballMatch::where('week', 1)->get();
        foreach ($afterMatches as $match) {
            $this->assertNotNull($match->home_score);
            $this->assertNotNull($match->away_score);
            $this->assertTrue($match->played);
            $this->assertGreaterThanOrEqual(0, $match->home_score);
            $this->assertLessThanOrEqual(10, $match->home_score);
        }
    }

    public function test_reset_clears_all_match_scores(): void
    {
        // Önce maçları oyna
        $this->postJson('/api/matches/play-all');

        // Sonra sıfırla
        $response = $this->postJson('/api/matches/reset');
        $response->assertStatus(200);

        // Tüm maçlar sıfırlanmış olmalı
        $matches = FootballMatch::all();
        foreach ($matches as $match) {
            $this->assertNull($match->home_score);
            $this->assertNull($match->away_score);
            $this->assertFalse($match->played);
        }
    }
}
