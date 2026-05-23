# Unit Test Tasarımı — Futbol Ligi Simülatörü

Tarih: 2026-05-23

## Amaç

Case gereksinimi olan unit testleri eklemek. Mevcut feature testler API uçlarını
uçtan uca kapsıyor; `tests/Unit/` boş. Çekirdek iş mantığı servisleri ve modeller
için, DB'ye dokunmayan (mock'lu) saf unit testler yazılacak.

## Kapsam

- **Dahil:** `SimulationService`, `LeagueTableService`, `PredictionService`, model
  ilişkileri/cast'leri (`FootballMatch`, `Team`).
- **Hariç:** İnce pass-through servisler (`TeamService`, `FootballMatchService`) ve
  repository'lerin DB entegrasyonu — bunlar mevcut feature testlerle zaten örtüşüyor.

## Hedeflenen Refactor (saf unit test'i mümkün kılmak için)

CLAUDE.md ilkesi: *servislerde doğrudan Eloquent çağrısı yok, tüm DB erişimi
repository üzerinden.* Üç servis bunu ihlal ediyor; düzeltilecek. Davranış birebir
korunacak — mevcut feature testler güvenlik ağı.

### `FootballMatchRepositoryInterface` + `FootballMatchRepository`
Eklenecek metotlar:
- `getPlayed()` — `FootballMatch::where('played', true)->get()`
- `save(FootballMatch $match)` — `$match->save()`
- `resetAll()` — `FootballMatch::query()->update([...null/false])`
- (`getUnplayed()` zaten mevcut, eager-load + week sıralı)

### Servisler
- `LeagueTableService`: `FootballMatchRepositoryInterface` enjekte edilir;
  `FootballMatch::where('played', true)->get()` → `getPlayed()`.
- `PredictionService`: `FootballMatchRepositoryInterface` enjekte edilir; doğrudan
  `FootballMatch::where('played', false)->with([...])->get()` → `getUnplayed()`.
- `SimulationService`: `$match->save()` → `repo->save($match)`; `resetLeague`'deki
  direct `update` → `repo->resetAll()`; `simulateWeek`'teki gereksiz `fresh()`
  kaldırılır (maçlar `getByWeek` ile zaten eager-load'lu ve yerinde mutasyona uğradı;
  ayrıca maç başına bir DB turu tasarrufu).

> `AppServiceProvider` binding'leri değişmez — constructor injection yeni
> bağımlılıkları otomatik çözer. API yanıt şekli değişmez (`playWeek` aynı maç
> nesnelerini döner; ilişkiler yüklü, skorlar dolu).

## Test Planı

Tüm unit testler `Tests\TestCase`'i extend eder, Mockery kullanır, **DB'ye
dokunmaz** (RefreshDatabase yok). Collaborator'lar mock'lanır, in-memory model
nesneleri kurulur.

### `tests/Unit/Services/LeagueTableServiceTest.php` (en yüksek değer)
- Oynanmış maç yoksa → tüm takımlar 0 puan / 0 oynanmış.
- Galibiyet → kazanana 3-0, kaybedene 0; beraberlik → her ikisine 1.
- Goller toplanır, averaj = atılan − yenilen.
- PL tiebreaker sıralaması: puan → averaj → atılan gol.

### `tests/Unit/Services/PredictionServiceTest.php`
- Oynanmamış maç yoksa → mevcut şampiyon %100, diğerleri %0 (deterministik).
- Maç varken → yüzdeler ~100 toplar, tüm takımlar mevcut, azalan sıralı.
  Düşük iterasyon + yalnız yapısal assertion (flaky değil).

### `tests/Unit/Services/SimulationServiceTest.php`
- `simulateMatch`: `mt_srand` ile deterministik; skorlar [0,5]; `played=true`;
  `repo->save` tam 1 kez. Güçlü ev sahibi ağırlıkta gol atar.
- `simulateWeek`: yalnız oynanmamış maçlar oynatılır (oynanmış atlanır), `save`
  yalnız onlar için çağrılır.
- `resetLeague`: `repo->resetAll` delegasyonu.

### `tests/Unit/Models/FootballMatchTest.php`
- `played` boolean cast; fillable alanlar; `homeTeam()`/`awayTeam()` BelongsTo,
  foreign key `home_team_id`/`away_team_id`, related `Team`.

### `tests/Unit/Models/TeamTest.php`
- Fillable alanlar (`name`, `strength`).

## Doğrulama

- `php artisan test` → tüm suite (eski feature + yeni unit) yeşil.
- `vendor/bin/pint` → kod formatı standart.
