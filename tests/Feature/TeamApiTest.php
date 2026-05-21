<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_teams_endpoint_returns_four_teams(): void
    {
        $response = $this->getJson('/api/teams');

        $response->assertStatus(200);
        $response->assertJsonCount(4);
    }

    public function test_teams_have_required_fields(): void
    {
        $response = $this->getJson('/api/teams');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['id', 'name', 'strength'],
        ]);
    }

    public function test_league_table_returns_four_teams_sorted_by_points(): void
    {
        $response = $this->getJson('/api/league-table');

        $response->assertStatus(200);
        $response->assertJsonCount(4);

        $table = $response->json();

        // Puanlar azalan sırada mı?
        for ($i = 0; $i < count($table) - 1; $i++) {
            $this->assertGreaterThanOrEqual(
                $table[$i + 1]['points'],
                $table[$i]['points'],
                'Lig tablosu puana göre azalan sırada olmalı'
            );
        }
    }

    public function test_predictions_return_percentages_summing_to_hundred(): void
    {
        $response = $this->getJson('/api/predictions');

        $response->assertStatus(200);
        $response->assertJsonCount(4);

        $predictions = $response->json();
        $total = array_sum(array_column($predictions, 'championship_chance'));

        // Yüzde toplamı ~100 olmalı (yuvarlama hatası için tolerans)
        $this->assertGreaterThan(99, $total);
        $this->assertLessThan(101, $total);
    }
}
