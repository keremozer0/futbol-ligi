# Unit Test Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Çekirdek iş mantığı servisleri ve modeller için DB'siz (mock'lu) saf unit testler eklemek; bunu mümkün kılmak için servislerdeki doğrudan Eloquent çağrılarını repository'ye taşımak.

**Architecture:** Üç servis (`LeagueTableService`, `PredictionService`, `SimulationService`) maç verisine doğrudan Eloquent ile erişiyor — bu CLAUDE.md ilkesini ihlal ediyor ve saf unit test'i engelliyor. Önce repository'ye 3 metot eklenip servisler oraya bağlanır (davranış birebir korunur, mevcut feature testler güvenlik ağı). Sonra Mockery + in-memory model nesneleriyle, RefreshDatabase kullanmadan unit testler yazılır.

**Tech Stack:** Laravel 13, PHP 8.5, PHPUnit 12, Mockery, SQLite (test için kullanılmayacak — mock'lu).

---

## File Structure

**Production (refactor):**
- `app/Repositories/FootballMatchRepositoryInterface.php` — +`getPlayed()`, +`save()`, +`resetAll()`
- `app/Repositories/FootballMatchRepository.php` — yeni metotların implementasyonu
- `app/Services/LeagueTableService.php` — repo enjekte, `getPlayed()` kullan
- `app/Services/PredictionService.php` — repo enjekte, `getUnplayed()` kullan
- `app/Services/SimulationService.php` — `save()`/`resetAll()` delegasyonu, gereksiz `fresh()` kaldır

**Tests (yeni):**
- `tests/Unit/Services/LeagueTableServiceTest.php`
- `tests/Unit/Services/PredictionServiceTest.php`
- `tests/Unit/Services/SimulationServiceTest.php`
- `tests/Unit/Models/FootballMatchTest.php`
- `tests/Unit/Models/TeamTest.php`

**Test stratejisi:** Servis testleri `PHPUnit\Framework\TestCase` extend eder + `MockeryPHPUnitIntegration` trait (Mockery auto-close + expectation'ları assertion sayar). Model nesneleri (`new FootballMatch([...])`, `setRelation`) DB'ye dokunmadan kurulur. Model testleri `Tests\TestCase` extend eder (app boot'lu ama RefreshDatabase yok — ilişki tanımı/cast için connection yeter, satır gerekmez).

---

## Task 1: Repository'ye maç erişim metotları ekle

**Files:**
- Modify: `app/Repositories/FootballMatchRepositoryInterface.php`
- Modify: `app/Repositories/FootballMatchRepository.php`

- [ ] **Step 1: Interface'e metotları ekle**

`app/Repositories/FootballMatchRepositoryInterface.php` tamamını şununla değiştir:

```php
<?php

namespace App\Repositories;

use App\Models\FootballMatch;

interface FootballMatchRepositoryInterface
{
    public function all();

    public function getByWeek(int $week);

    public function getUnplayed();

    public function getPlayed();

    public function find(int $id);

    public function save(FootballMatch $match): void;

    public function resetAll(): void;
}
```

- [ ] **Step 2: Implementasyonu ekle**

`app/Repositories/FootballMatchRepository.php` içinde `find()` metodundan sonra (sınıf kapanış `}`'inden önce) şu metotları ekle:

```php
    public function getPlayed()
    {
        return FootballMatch::where('played', true)->get();
    }

    public function save(FootballMatch $match): void
    {
        $match->save();
    }

    public function resetAll(): void
    {
        FootballMatch::query()->update([
            'home_score' => null,
            'away_score' => null,
            'played' => false,
        ]);
    }
```

- [ ] **Step 3: Söz dizimi kontrolü**

Run: `php -l app/Repositories/FootballMatchRepository.php && php -l app/Repositories/FootballMatchRepositoryInterface.php`
Expected: `No syntax errors detected` (her ikisi için)

- [ ] **Step 4: Commit**

```bash
git add app/Repositories/FootballMatchRepositoryInterface.php app/Repositories/FootballMatchRepository.php
git commit -m "feat: maç repository'sine getPlayed/save/resetAll eklendi"
```

---

## Task 2: LeagueTableService'i repository'ye bağla

**Files:**
- Modify: `app/Services/LeagueTableService.php`

- [ ] **Step 1: Import'u değiştir**

`use App\Models\FootballMatch;` satırını şununla değiştir:

```php
use App\Repositories\FootballMatchRepositoryInterface;
```

- [ ] **Step 2: Constructor'a repo enjekte et**

Constructor'ı şununla değiştir:

```php
    public function __construct(
        private TeamRepositoryInterface $teamRepository,
        private FootballMatchRepositoryInterface $matchRepository
    ) {}
```

- [ ] **Step 3: Doğrudan sorguyu repo çağrısıyla değiştir**

Şu satırı:

```php
        $matches = FootballMatch::where('played', true)->get();
```

şununla değiştir:

```php
        $matches = $this->matchRepository->getPlayed();
```

- [ ] **Step 4: Feature testler hâlâ yeşil mi (güvenlik ağı)**

Run: `php artisan test --filter=TeamApiTest`
Expected: PASS (özellikle `test_league_table_returns_four_teams_sorted_by_points`)

- [ ] **Step 5: Commit**

```bash
git add app/Services/LeagueTableService.php
git commit -m "refactor: LeagueTableService maçları repository üzerinden alıyor"
```

---

## Task 3: PredictionService'i repository'ye bağla

**Files:**
- Modify: `app/Services/PredictionService.php`

- [ ] **Step 1: Import'u değiştir**

`use App\Models\FootballMatch;` satırını şununla değiştir:

```php
use App\Repositories\FootballMatchRepositoryInterface;
```

- [ ] **Step 2: Constructor'a repo enjekte et**

Constructor'ı şununla değiştir:

```php
    public function __construct(
        private LeagueTableServiceInterface $leagueTableService,
        private FootballMatchRepositoryInterface $matchRepository
    ) {}
```

- [ ] **Step 3: Doğrudan sorguyu repo çağrısıyla değiştir**

Şu bloğu:

```php
        $unplayedMatches = FootballMatch::where('played', false)
            ->with(['homeTeam', 'awayTeam'])
            ->get();
```

şununla değiştir:

```php
        $unplayedMatches = $this->matchRepository->getUnplayed();
```

- [ ] **Step 4: Feature testler hâlâ yeşil mi**

Run: `php artisan test --filter=TeamApiTest`
Expected: PASS (özellikle `test_predictions_return_percentages_summing_to_hundred`)

- [ ] **Step 5: Commit**

```bash
git add app/Services/PredictionService.php
git commit -m "refactor: PredictionService oynanmamış maçları repository'den alıyor"
```

---

## Task 4: SimulationService yazmalarını repository'ye taşı

**Files:**
- Modify: `app/Services/SimulationService.php`

- [ ] **Step 1: simulateMatch'te save delegasyonu**

`simulateMatch` içindeki şu satırı:

```php
        $match->save();
```

şununla değiştir:

```php
        $this->matchRepository->save($match);
```

- [ ] **Step 2: simulateWeek'te gereksiz fresh()'i kaldır**

Şu satırı:

```php
                $playedMatches[] = $match->fresh(['homeTeam', 'awayTeam']);
```

şununla değiştir (maç zaten getByWeek ile eager-load'lu ve yerinde mutasyona uğradı):

```php
                $playedMatches[] = $match;
```

- [ ] **Step 3: resetLeague'i repo'ya delege et**

`resetLeague` gövdesindeki şu bloğu:

```php
        FootballMatch::query()->update([
            'home_score' => null,
            'away_score' => null,
            'played' => false,
        ]);
```

şununla değiştir:

```php
        $this->matchRepository->resetAll();
```

> Not: `use App\Models\FootballMatch;` import'u KALIR — `simulateMatch(FootballMatch $match)` tip imzasında kullanılıyor.

- [ ] **Step 4: Feature testler hâlâ yeşil mi**

Run: `php artisan test --filter=MatchSimulationTest`
Expected: PASS (play/1, play-all, reset uçları)

- [ ] **Step 5: Commit**

```bash
git add app/Services/SimulationService.php
git commit -m "refactor: SimulationService yazmaları repository üzerinden, gereksiz fresh() kaldırıldı"
```

---

## Task 5: LeagueTableService unit testleri

**Files:**
- Test: `tests/Unit/Services/LeagueTableServiceTest.php`

- [ ] **Step 1: Test dosyasını yaz**

```php
<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Repositories\TeamRepositoryInterface;
use App\Services\LeagueTableService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class LeagueTableServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function team(int $id, string $name): Team
    {
        $team = new Team(['name' => $name]);
        $team->id = $id;

        return $team;
    }

    private function makeMatch(int $homeId, int $awayId, int $homeScore, int $awayScore): FootballMatch
    {
        return new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'played' => true,
        ]);
    }

    private function makeService($teams, $matches): LeagueTableService
    {
        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('all')->andReturn(collect($teams));

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getPlayed')->andReturn(collect($matches));

        return new LeagueTableService($teamRepo, $matchRepo);
    }

    private function rowFor(array $table, int $teamId): array
    {
        foreach ($table as $row) {
            if ($row['team_id'] === $teamId) {
                return $row;
            }
        }

        $this->fail("Tabloda {$teamId} id'li takım yok");
    }

    public function test_no_matches_means_all_teams_zeroed(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            []
        );

        $table = $service->calculate();

        $this->assertCount(2, $table);
        foreach ($table as $row) {
            $this->assertSame(0, $row['played']);
            $this->assertSame(0, $row['points']);
            $this->assertSame(0, $row['goal_difference']);
        }
    }

    public function test_win_awards_three_points_loss_zero(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            [$this->makeMatch(1, 2, 2, 0)]
        );

        $table = $service->calculate();
        $winner = $this->rowFor($table, 1);
        $loser = $this->rowFor($table, 2);

        $this->assertSame(1, $winner['played']);
        $this->assertSame(1, $winner['won']);
        $this->assertSame(0, $winner['lost']);
        $this->assertSame(3, $winner['points']);
        $this->assertSame(2, $winner['goals_for']);
        $this->assertSame(0, $winner['goals_against']);
        $this->assertSame(2, $winner['goal_difference']);

        $this->assertSame(1, $loser['lost']);
        $this->assertSame(0, $loser['points']);
        $this->assertSame(-2, $loser['goal_difference']);
    }

    public function test_draw_awards_one_point_each(): void
    {
        $service = $this->makeService(
            [$this->team(1, 'Alpha'), $this->team(2, 'Beta')],
            [$this->makeMatch(1, 2, 1, 1)]
        );

        $table = $service->calculate();

        $this->assertSame(1, $this->rowFor($table, 1)['drawn']);
        $this->assertSame(1, $this->rowFor($table, 1)['points']);
        $this->assertSame(1, $this->rowFor($table, 2)['drawn']);
        $this->assertSame(1, $this->rowFor($table, 2)['points']);
    }

    public function test_orders_by_goal_difference_when_points_equal(): void
    {
        // A ve B eşit puan (3), A daha iyi averaj
        $service = $this->makeService(
            [$this->team(1, 'A'), $this->team(2, 'B'), $this->team(3, 'C')],
            [
                $this->makeMatch(1, 3, 3, 0), // A 3-0 C  -> A: 3p, GD+3
                $this->makeMatch(2, 3, 1, 0), // B 1-0 C  -> B: 3p, GD+1
            ]
        );

        $table = $service->calculate();

        $this->assertSame(1, $table[0]['team_id']); // A
        $this->assertSame(2, $table[1]['team_id']); // B
        $this->assertSame(3, $table[2]['team_id']); // C
    }

    public function test_orders_by_goals_for_when_points_and_gd_equal(): void
    {
        // A ve B eşit puan (3) ve eşit averaj (+1); A daha çok gol atmış
        $service = $this->makeService(
            [$this->team(1, 'A'), $this->team(2, 'B'), $this->team(3, 'C'), $this->team(4, 'D')],
            [
                $this->makeMatch(1, 3, 2, 1), // A 2-1 C -> A: 3p, GD+1, GF2
                $this->makeMatch(2, 4, 1, 0), // B 1-0 D -> B: 3p, GD+1, GF1
            ]
        );

        $table = $service->calculate();

        $this->assertSame(1, $table[0]['team_id']); // A (daha çok atılan gol)
        $this->assertSame(2, $table[1]['team_id']); // B
    }
}
```

- [ ] **Step 2: Testleri çalıştır**

Run: `php artisan test tests/Unit/Services/LeagueTableServiceTest.php`
Expected: PASS (5 test). Eğer FAIL ederse mantığı/fixture'ı incele — refactor'ın davranışı koruduğunu doğrula.

- [ ] **Step 3: Commit**

```bash
git add tests/Unit/Services/LeagueTableServiceTest.php
git commit -m "test: LeagueTableService için unit testler"
```

---

## Task 6: PredictionService unit testleri

**Files:**
- Test: `tests/Unit/Services/PredictionServiceTest.php`

- [ ] **Step 1: Test dosyasını yaz**

```php
<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Services\LeagueTableServiceInterface;
use App\Services\PredictionService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class PredictionServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function tableRow(int $id, string $name, int $points = 0, int $gd = 0, int $gf = 0): array
    {
        return [
            'team_id' => $id,
            'name' => $name,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'goals_for' => $gf,
            'goals_against' => 0,
            'goal_difference' => $gd,
            'points' => $points,
        ];
    }

    private function team(int $id, string $name, int $strength): Team
    {
        $team = new Team(['name' => $name, 'strength' => $strength]);
        $team->id = $id;

        return $team;
    }

    private function unplayedMatch(int $homeId, int $awayId, Team $home, Team $away): FootballMatch
    {
        $match = new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'played' => false,
        ]);
        $match->setRelation('homeTeam', $home);
        $match->setRelation('awayTeam', $away);

        return $match;
    }

    private function rowFor(array $result, int $teamId): array
    {
        foreach ($result as $row) {
            if ($row['team_id'] === $teamId) {
                return $row;
            }
        }

        $this->fail("Sonuçta {$teamId} id'li takım yok");
    }

    public function test_current_leader_is_certain_champion_when_no_matches_left(): void
    {
        $leagueTable = Mockery::mock(LeagueTableServiceInterface::class);
        $leagueTable->shouldReceive('calculate')->andReturn([
            $this->tableRow(1, 'Alpha', 9, 5, 8),
            $this->tableRow(2, 'Beta', 3, -2, 2),
        ]);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getUnplayed')->andReturn(collect([]));

        $service = new PredictionService($leagueTable, $matchRepo);
        $result = $service->calculate();

        $this->assertCount(2, $result);
        $this->assertSame(100.0, $this->rowFor($result, 1)['championship_chance']);
        $this->assertSame(0.0, $this->rowFor($result, 2)['championship_chance']);
    }

    public function test_chances_sum_to_hundred_and_are_sorted_when_matches_remain(): void
    {
        $leagueTable = Mockery::mock(LeagueTableServiceInterface::class);
        $leagueTable->shouldReceive('calculate')->andReturn([
            $this->tableRow(1, 'Alpha'),
            $this->tableRow(2, 'Beta'),
        ]);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getUnplayed')->andReturn(collect([
            $this->unplayedMatch(1, 2, $this->team(1, 'Alpha', 80), $this->team(2, 'Beta', 50)),
        ]));

        $service = new PredictionService($leagueTable, $matchRepo);
        $result = $service->calculate(50);

        $this->assertCount(2, $result);

        $total = array_sum(array_column($result, 'championship_chance'));
        $this->assertGreaterThan(99, $total);
        $this->assertLessThan(101, $total);

        // Azalan sırada
        $this->assertGreaterThanOrEqual(
            $result[1]['championship_chance'],
            $result[0]['championship_chance']
        );

        // Her satırda beklenen anahtarlar var
        foreach ($result as $row) {
            $this->assertArrayHasKey('team_id', $row);
            $this->assertArrayHasKey('name', $row);
            $this->assertArrayHasKey('championship_chance', $row);
        }
    }
}
```

- [ ] **Step 2: Testleri çalıştır**

Run: `php artisan test tests/Unit/Services/PredictionServiceTest.php`
Expected: PASS (2 test)

- [ ] **Step 3: Commit**

```bash
git add tests/Unit/Services/PredictionServiceTest.php
git commit -m "test: PredictionService için unit testler"
```

---

## Task 7: SimulationService unit testleri

**Files:**
- Test: `tests/Unit/Services/SimulationServiceTest.php`

- [ ] **Step 1: Test dosyasını yaz**

```php
<?php

namespace Tests\Unit\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use App\Repositories\FootballMatchRepositoryInterface;
use App\Services\SimulationService;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class SimulationServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private function team(int $id, string $name, int $strength): Team
    {
        $team = new Team(['name' => $name, 'strength' => $strength]);
        $team->id = $id;

        return $team;
    }

    private function makeMatch(int $homeId, int $awayId, Team $home, Team $away, bool $played = false): FootballMatch
    {
        $match = new FootballMatch([
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'played' => $played,
        ]);
        $match->setRelation('homeTeam', $home);
        $match->setRelation('awayTeam', $away);

        return $match;
    }

    public function test_simulate_match_sets_scores_and_marks_played(): void
    {
        mt_srand(12345);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('save')->once();
        $service = new SimulationService($matchRepo);

        $match = $this->makeMatch(1, 2, $this->team(1, 'A', 80), $this->team(2, 'B', 60));
        $service->simulateMatch($match);

        $this->assertTrue($match->played);
        $this->assertIsInt($match->home_score);
        $this->assertIsInt($match->away_score);
        $this->assertGreaterThanOrEqual(0, $match->home_score);
        $this->assertLessThanOrEqual(5, $match->home_score);
        $this->assertGreaterThanOrEqual(0, $match->away_score);
        $this->assertLessThanOrEqual(5, $match->away_score);
    }

    public function test_strong_home_team_outscores_weak_away_over_many_runs(): void
    {
        mt_srand(2024);

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('save');
        $service = new SimulationService($matchRepo);

        $homeTotal = 0;
        $awayTotal = 0;
        for ($i = 0; $i < 200; $i++) {
            $match = $this->makeMatch(1, 2, $this->team(1, 'A', 99), $this->team(2, 'B', 20));
            $service->simulateMatch($match);
            $homeTotal += $match->home_score;
            $awayTotal += $match->away_score;
        }

        $this->assertGreaterThan($awayTotal, $homeTotal);
    }

    public function test_simulate_week_only_plays_unplayed_matches(): void
    {
        $alreadyPlayed = $this->makeMatch(1, 2, $this->team(1, 'A', 80), $this->team(2, 'B', 70), played: true);
        $alreadyPlayed->home_score = 1;
        $alreadyPlayed->away_score = 0;

        $toPlay = $this->makeMatch(3, 4, $this->team(3, 'C', 80), $this->team(4, 'D', 70));

        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('getByWeek')->with(1)->andReturn(collect([$alreadyPlayed, $toPlay]));
        $matchRepo->shouldReceive('save')->once(); // sadece oynanmamış maç kaydedilir
        $service = new SimulationService($matchRepo);

        $result = $service->simulateWeek(1);

        $this->assertCount(1, $result);
        $this->assertSame($toPlay, $result[0]);
        $this->assertTrue($toPlay->played);
    }

    public function test_reset_league_delegates_to_repository(): void
    {
        $matchRepo = Mockery::mock(FootballMatchRepositoryInterface::class);
        $matchRepo->shouldReceive('resetAll')->once();
        $service = new SimulationService($matchRepo);

        $service->resetLeague();
    }
}
```

- [ ] **Step 2: Testleri çalıştır**

Run: `php artisan test tests/Unit/Services/SimulationServiceTest.php`
Expected: PASS (4 test)

- [ ] **Step 3: Commit**

```bash
git add tests/Unit/Services/SimulationServiceTest.php
git commit -m "test: SimulationService için unit testler"
```

---

## Task 8: Model unit testleri

**Files:**
- Test: `tests/Unit/Models/FootballMatchTest.php`
- Test: `tests/Unit/Models/TeamTest.php`

- [ ] **Step 1: FootballMatch test dosyasını yaz**

```php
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
```

- [ ] **Step 2: Team test dosyasını yaz**

```php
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
```

- [ ] **Step 3: Testleri çalıştır**

Run: `php artisan test tests/Unit/Models/`
Expected: PASS (5 test)

- [ ] **Step 4: Commit**

```bash
git add tests/Unit/Models/FootballMatchTest.php tests/Unit/Models/TeamTest.php
git commit -m "test: FootballMatch ve Team modelleri için unit testler"
```

---

## Task 9: Tam suite + format

**Files:** yok (doğrulama + format)

- [ ] **Step 1: Tüm test suite'ini çalıştır**

Run: `php artisan test`
Expected: PASS — eski feature testler + yeni unit testler hep birlikte yeşil.

- [ ] **Step 2: Kod formatı**

Run: `vendor/bin/pint`
Expected: Değiştirilen dosyalar `PASS`/fixed olarak listelenir.

- [ ] **Step 3: Pint sonrası testleri tekrar çalıştır**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 4: Commit (Pint değişiklik yaptıysa)**

```bash
git add -A
git commit -m "style: Pint ile format" || echo "format değişikliği yok"
```
