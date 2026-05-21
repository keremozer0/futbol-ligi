# CLAUDE.md

This file provides guidance to AI assistants (Claude Code, Cursor, etc.) when working with code in this repository.

## Project Overview

A football league simulator for a 4-team Premier League format. Simulates matches based on team strength, computes league standings, and predicts championship probabilities using Monte Carlo simulation.

**Tech Stack:** Laravel 13, PHP 8.5, SQLite, Vue 3 + Pinia (bundled with Vite into the Laravel app), Docker.

The frontend is **not** a separate project. The Vue 3 dashboard lives in `resources/js/`, is compiled by Vite into `public/build`, and is served by Laravel from the same origin as the API. There is no CORS and no dev proxy — the dashboard calls `/api/*` directly. `routes/web.php` serves the `welcome` Blade view at `/`, which loads the Vite bundle (`@vite(['resources/js/main.js'])`) and hosts `<div id="app">` for Vue to mount.

## Architecture Principles

### Layered Architecture

- **Controllers** are thin HTTP adapters. They never touch models directly. They only call services and return responses.
- **Services** hold business logic (simulation algorithms, league table computation, predictions).
- **Repositories** are the only layer that talks to Eloquent models and the database.
- **Interfaces** are used for both services and repositories, bound in `AppServiceProvider`. This allows dependency injection and easier testing.

### SOLID Adherence

- **Single Responsibility:** Each service does one thing (SimulationService simulates, LeagueTableService computes table, PredictionService runs Monte Carlo).
- **Dependency Inversion:** Controllers and services depend on interfaces, not concrete implementations.

## Code Conventions

### Naming

- Models: PascalCase singular (`Team`, `FootballMatch`)
- Controllers: PascalCase + `Controller` suffix
- Services: PascalCase + `Service` suffix, with matching `Interface`
- Repositories: PascalCase + `Repository` suffix, with matching `Interface`

### File Organization

- Interfaces live next to their implementations (`app/Services/`, `app/Repositories/`)
- API controllers live in `app/Http/Controllers/Api/`
- All API routes are in `routes/api.php` under the `/api` prefix
- The Vue frontend lives in `resources/js/` — `main.js` (entry, mounts to `#app`), `App.vue`, `components/`, `stores/` (Pinia), and `style.css`. Vite config and entry point are in the root `vite.config.js`.

### Database

- Foreign keys cascade on delete where appropriate
- Indexes are added explicitly in migrations (e.g., `week`, `played` columns on `football_matches`)
- The `football_matches` table is named to avoid the PHP 8 `match` keyword collision

## Important Notes

### Why `FootballMatch` instead of `Match`?

PHP 8 reserves `match` as a keyword. Using `Match` as a class name causes parse errors. We use `FootballMatch` everywhere — model, migration, controller, route names follow `/matches/*` for URL clarity but the model is `FootballMatch`.

### Eager Loading

The `FootballMatchRepository::all()` method uses `with(['homeTeam', 'awayTeam'])` to avoid the N+1 query problem when listing matches with their teams.

### Simulation Algorithm

- Goals are generated via a Poisson-like distribution based on the ratio of attacker strength to defender strength.
- Home teams get a 10% strength boost (home advantage).
- Each match calculation does 5 random trials, so scores typically range 0-5.

### Monte Carlo Predictions

- Default 1000 iterations.
- For each iteration, the current league state is cloned and remaining matches are simulated.
- Championship counts are converted to percentages.
- Sort order matches Premier League tiebreakers: points → goal difference → goals for.

## Common Tasks

### Adding a new endpoint

1. Add method to relevant Controller (`TeamController` or `FootballMatchController`)
2. Inject service via constructor if business logic is needed
3. Add route in `routes/api.php`
4. Never instantiate models directly in the controller

### Adding a new service

1. Create `XxxServiceInterface.php` in `app/Services/`
2. Create `XxxService.php` implementing the interface
3. Register binding in `AppServiceProvider::register()`
4. Inject via constructor wherever needed

### Running the project

```bash
docker compose up --build
```

One command builds the Vue assets and starts Laravel. Both the dashboard and the API are served at `localhost:8000` (dashboard at `/`, API under `/api`). For frontend hot-reload during local development, run `npm run dev` (Vite on `localhost:5173`) alongside `php artisan serve`.

## Constraints

- No unused dependencies. Every package in `composer.json` must justify its presence.
- No business logic in controllers.
- No direct Eloquent calls outside repositories.
- Every database interaction goes through a repository.