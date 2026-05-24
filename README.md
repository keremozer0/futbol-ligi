# Futbol Ligi — Premier League Simulator

A small Laravel app that simulates a 4-team Premier League-style season. It generates fixtures, plays them week-by-week using a strength-based stochastic model, computes the live standings, and projects each team's championship probability via Monte Carlo simulation.

It ships as a **single application**: the Laravel backend exposes a JSON API under `/api`, and a bundled Vue 3 + Pinia dashboard (built with Vite, compiled into Laravel's `public/build`) is served from the same origin. One `docker compose up --build` brings up both — open `http://localhost:8000` and you land directly on the dashboard.

The project is intentionally compact — one service per responsibility, one repository per aggregate — and is meant as a clean reference for the Repository-Service pattern in Laravel.

---

## Tech Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13.9 |
| Language | PHP 8.5 (CLI) |
| Database | MySQL 8 (runs as its own `mysql` Compose service) |
| Frontend | Vue 3 + Pinia, bundled with Vite and served by Laravel |
| Auth | Laravel Sanctum (scaffolded, not yet required by endpoints) |
| Runtime | Docker / Docker Compose |
| HTTP server | nginx + php-fpm (separate containers) |

> Tests run against an in-memory SQLite database (configured in `phpunit.xml`) for speed, so they need no running MySQL server. The application itself uses MySQL.

---

## Architecture

The codebase follows the **Repository-Service** pattern with interface-based dependency injection. Controllers are thin: they receive interfaces in their constructor and delegate every operation.

```
app/
├── Http/Controllers/Api/
│   ├── TeamController.php           # injects TeamRepo + LeagueTable + Prediction
│   └── FootballMatchController.php  # injects MatchRepo + Simulation
├── Repositories/
│   ├── TeamRepositoryInterface.php
│   ├── TeamRepository.php
│   ├── FootballMatchRepositoryInterface.php
│   └── FootballMatchRepository.php
├── Services/
│   ├── SimulationServiceInterface.php       # plays matches, resets the league
│   ├── SimulationService.php
│   ├── LeagueTableServiceInterface.php      # computes standings from played matches
│   ├── LeagueTableService.php
│   ├── PredictionServiceInterface.php       # Monte Carlo championship odds
│   └── PredictionService.php
└── Models/
    ├── Team.php
    └── FootballMatch.php
```

### Why this layering?

- **Repositories** isolate Eloquent. Services never call `Team::query()` directly — they ask the repo. This keeps query logic in one place and makes services trivially mockable.
- **Services** hold the business rules (simulation, table computation, prediction). They depend on repository *interfaces*, not concrete classes, so swapping the persistence layer (e.g., moving to MySQL or an in-memory test double) is a binding change, not a rewrite.
- **Controllers** are pure HTTP adapters — input validation and JSON serialization, nothing else.

Interface-to-implementation bindings live in `AppServiceProvider` and are resolved by Laravel's container.

---

## Running with Docker

The stack runs as **three separate containers** on a shared Docker network (`futbol-ligi`), each with a single responsibility:

| Service | Image / build | Role |
|---|---|---|
| `app` | built from `Dockerfile` | **Application — PHP-FPM only.** Listens on `:9000` and runs the Laravel API + Vue dashboard. It contains no web server. |
| `nginx` | `nginx:alpine` (stock image) | **Web server.** Published on `localhost:8000`; serves static files (the compiled Vue bundle, images) directly and forwards every PHP request to `app:9000` over FastCGI. |
| `mysql` | `mysql:8` | **Database** (`futbol_ligi`), data persisted in the `mysql_data` volume. |

How they connect:

- Containers reach each other by service name over the `futbol-ligi` network — `nginx` proxies to `app:9000`, and `app` connects to `mysql:3306`.
- `nginx` is the stock `nginx:alpine` image; its config is mounted read-only from `docker/nginx/default.conf`, so no custom nginx image is built.
- The project directory is bind-mounted into both `app` and `nginx` (`./:/var/www/html`), so `nginx` serves the static files (`public/build`) directly and `app` runs the same code.
- All three containers have healthchecks: `mysql` via `mysqladmin ping`, `app` by checking php-fpm is listening on `:9000`, and `nginx` by hitting Laravel's `/up` endpoint through the full chain.

During the image build, composer + npm dependencies are installed and the Vue dashboard is compiled with `npm run build`. Migrations and seeding **do not run at build time** (the database server isn't up yet) — instead the `app` container waits for MySQL to become healthy, then on **first launch** runs `migrate:fresh --seed`. On later restarts it keeps the data in the `mysql_data` volume and only applies any pending migrations.

```bash
docker compose up --build
```

First build takes 3-5 minutes (composer install + npm install + apt packages). Subsequent builds are cached. MySQL can take ~20-30s to become healthy on the very first start; the `app` container waits for it automatically via a healthcheck.

To reset the database back to a freshly seeded state at any time:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

To wipe everything including the persisted MySQL volume and start completely clean:

```bash
docker compose down -v
docker compose up --build
```

Once up, open the dashboard in your browser:

```
http://localhost:8000
```

The JSON API is served from the same origin under `http://localhost:8000/api`.

To stop (containers stop, the `mysql_data` volume is kept):

```bash
docker compose down
```

---

## API Endpoints

Base URL: `http://localhost:8000/api`

### Health check

```http
GET /api/welcome
```

Returns a small JSON payload confirming the API is reachable.

```bash
curl http://localhost:8000/api/welcome
```

### Teams

```http
GET /api/teams
```

Lists all teams with their `id`, `name`, and `strength` rating.

```bash
curl http://localhost:8000/api/teams
```

### Matches

```http
GET  /api/matches              # all fixtures
GET  /api/matches/week/{week}  # fixtures for a specific week (1-6)
POST /api/matches/play/{week}  # simulate every unplayed match in that week
POST /api/matches/play-all     # simulate the entire remaining season
POST /api/matches/reset        # clear all results, mark every match unplayed
```

```bash
# Inspect week 1 fixtures
curl http://localhost:8000/api/matches/week/1

# Play week 1
curl -X POST http://localhost:8000/api/matches/play/1

# Play the whole season at once
curl -X POST http://localhost:8000/api/matches/play-all

# Start over
curl -X POST http://localhost:8000/api/matches/reset
```

### League table

```http
GET /api/league-table
```

Computes the standings on the fly from all played matches. Returns rows sorted by Premier League tiebreakers: **points → goal difference → goals scored**.

```bash
curl http://localhost:8000/api/league-table
```

Response shape:

```json
[
  {
    "team_id": 1,
    "name": "Chelsea",
    "played": 3,
    "won": 2,
    "drawn": 1,
    "lost": 0,
    "goals_for": 7,
    "goals_against": 2,
    "goal_difference": 5,
    "points": 7
  }
]
```

### Championship predictions

```http
GET /api/predictions
```

Runs a 1000-iteration Monte Carlo over the remaining unplayed fixtures and returns each team's championship probability. If every match has been played, the actual champion returns 100% and everyone else 0%.

```bash
curl http://localhost:8000/api/predictions
```

Response shape:

```json
[
  { "team_id": 3, "name": "Manchester City", "championship_chance": 47.2 },
  { "team_id": 1, "name": "Chelsea",         "championship_chance": 38.1 },
  { "team_id": 2, "name": "Arsenal",         "championship_chance": 11.4 },
  { "team_id": 4, "name": "Liverpool",       "championship_chance": 3.3 }
]
```

---

## Simulation Algorithm

The simulator turns two team strength ratings into a realistic-looking scoreline using a strength ratio and a Poisson-like sampling step.

### Match simulation (`SimulationService::simulateMatch`)

1. **Apply home advantage.** The home team's effective strength is multiplied by 1.1:
   ```
   effective_home = home.strength * 1.1
   effective_away = away.strength
   ```
2. **Generate goals independently for each side** using the helper below, passing the team's own strength as the attacker and the opponent's as the defender.
3. **Persist the result.** Both scores and `played = true` are written to the `football_matches` row.

### Goal generation (`generateGoals`)

For one side:

```
ratio          = attacker / (attacker + defender)   # 0..1 share of strength
expected_goals = ratio * 4                          # scaled to a 0-4 range
```

Then 5 independent Bernoulli trials are run, each with probability `expected_goals / 5`. The count of successes is the number of goals. This produces a Poisson-like distribution centered on `expected_goals`, with natural variance and an upper bound of 5 goals per side.

A team that is much stronger than its opponent will see `ratio` approach 1 and `expected_goals` approach 4, making 2-3 goal performances common. Evenly matched teams hover around `ratio = 0.5`, `expected_goals = 2`, which typically produces 1-2 goals.

### League table computation (`LeagueTableService::calculate`)

For every played match, both teams' rows are updated:

- `played++` for both
- Goals for/against tallied symmetrically
- Result resolution:
  - Win → +3 points for winner, increment `won` / `lost`
  - Draw → +1 point each, increment `drawn`
- `goal_difference = goals_for - goals_against` computed after the loop
- Final sort: `points DESC, goal_difference DESC, goals_for DESC`

### Championship probability (`PredictionService::calculate`)

1. Take the current real standings as the starting point.
2. Take the list of unplayed matches.
3. Repeat 1,000 times:
   - Clone the standings.
   - Simulate every remaining match using the same goal-generation logic as the live simulator.
   - Update the cloned table with each simulated result.
   - Sort the cloned table and record which team finished first.
4. Each team's championship probability is `(times finished first) / 1000`.

The same scoring model is used for both live simulation and prediction, so the projected odds stay consistent with how matches actually play out when triggered.

---

## Local Development (without Docker)

If you'd rather run on the host, you need PHP 8.2+, Composer, Node.js 18+, and a MySQL 8 server.

Easiest path: keep using the Dockerized MySQL (`docker compose up -d mysql`) and point the host app at it by setting `DB_HOST=127.0.0.1` in your `.env`. Otherwise create a local database/user that matches `.env` (`futbol_ligi` / `laravel` / `secret`).

```bash
composer install
npm install
cp .env.example .env          # if no .env exists
# .env'de DB_HOST=127.0.0.1 yapın (host'tan MySQL'e erişim için)
php artisan key:generate
php artisan migrate --seed

npm run build                 # compile the Vue dashboard once
php artisan serve
```

The app (dashboard + API) will be available at `http://localhost:8000`.

While iterating on the frontend, run the Vite dev server alongside `php artisan serve` for hot module replacement:

```bash
npm run dev
```

---

## Project Layout

```
.
├── app/
│   ├── Http/Controllers/Api/   # thin HTTP layer
│   ├── Models/                 # Team, FootballMatch
│   ├── Repositories/           # data access, interface-bound
│   └── Services/               # business logic, interface-bound
├── database/
│   ├── factories/              # model factories (used by seeders)
│   ├── migrations/             # schema definitions
│   └── seeders/                # TeamSeeder (4 PL clubs) + FixtureService (random fixtures)
├── resources/
│   ├── js/                     # Vue 3 dashboard (entry: main.js, mounts to #app)
│   │   ├── App.vue
│   │   ├── components/         # LeagueTable, WeeklyMatches, Predictions, ActionBar
│   │   ├── stores/             # Pinia store (league.js)
│   │   └── style.css
│   └── views/
│       └── welcome.blade.php   # loads the Vite bundle and hosts <div id="app">
├── routes/
│   ├── api.php                 # all REST routes
│   └── web.php                 # serves the dashboard at /
├── vite.config.js              # Vite + Vue plugin, entry resources/js/main.js
├── docker/
│   ├── nginx/default.conf      # nginx site config (mounted into the nginx container)
│   └── app-entrypoint.sh       # app container start: wait for MySQL, migrate/seed, run php-fpm
├── Dockerfile                  # PHP-FPM image; installs deps + builds assets during image build
├── docker-compose.yml          # app (php-fpm) + nginx + mysql, on a shared network
└── .dockerignore
```
