# Chess Analysis

Paste a Lichess link or a PGN, pick a game from your Chess.com account, choose a
depth and get a full Stockfish analysis of the game: evaluation bar, best moves,
move classifications (inaccuracy/mistake/blunder), evaluation graph, per-side
accuracy and the detected opening – updated live while the engine is running.

Built as a Laravel monolith with an Inertia/React/Tailwind frontend. Stockfish
only ever runs inside queue workers, never in web requests.

## Stack

| Area | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.5 |
| Frontend | React + TypeScript (Inertia.js), Vite, Tailwind CSS 4 |
| Data fetching | TanStack Query (polling) |
| Database | PostgreSQL |
| Queue / cache / sessions | Redis |
| Engine | Stockfish 19 (official release binary, UCI) |
| Tests | PHPUnit, Vitest |

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

Open <http://localhost:8080>.

On first start the `init` service runs the migrations and seeds the openings
(~40 s, only once). The Vite container provides hot reload on port 5173; if you
don't need it, `docker compose up -d app web worker scheduler db redis init`.

Dev mode uses a throwaway `APP_KEY` default. For production, set a real one
(`php artisan key:generate` writes it to `.env`).

## How it works

1. `POST /analyses` validates the input, fetches/parses the game
   (`LichessImporter`, `ChessComImporter` or `PgnImporter`), stores a `Game` and
   a queued `Analysis`, and dispatches `AnalyzeGameJob`.
2. The worker runs Stockfish over every position (one process per game) and
   saves each result as soon as it is available, updating `progress`.
3. Afterwards moves are classified from win-chance losses, accuracy is
   computed per side and the opening is detected by EPD matching.
4. The analysis page polls `GET /api/analyses/{id}` and renders partial results
   while the job is running.

## Configuration

Everything chess-specific lives in `config/chess.php` and is controlled by
environment variables (see `.env.example`):

| Variable | Default | Meaning |
|---|---|---|
| `STOCKFISH_PATH` | `/usr/local/bin/stockfish` | Engine binary |
| `STOCKFISH_VERSION` | `sf_19` | Used for analysis de-duplication |
| `CHESS_DEPTH_MIN` / `_MAX` / `_DEFAULT` | 8 / 24 / 14 | User-selectable depth |
| `CHESS_ENGINE_THREADS` | 1 | Stockfish threads **per worker** |
| `CHESS_ENGINE_HASH` | 128 | Stockfish hash in MB |
| `CHESS_ENGINE_MULTIPV` | 3 | Engine lines per position (needed for Great moves; 1 disables it) |
| `CHESS_ENGINE_POSITION_TIMEOUT` | 120 | Seconds per position |
| `CHESS_ENGINE_JOB_TIMEOUT` | 3600 | Seconds per job |
| `CHESS_CLASSIFICATION_GREAT_GAP` | 0.15 | Win-chance gap to the second line for a Great move |
| `CHESS_CLASSIFICATION_BRILLIANT_SACRIFICE` | 200 | Minimum sacrifice in centipawns for a Brilliant move |
| `CHESS_CLASSIFICATION_BRILLIANT_WIN_CHANCE` | 0.55 | Minimum win chance after a Brilliant move |
| `CHESS_RETENTION_DAYS` | 30 | Pruned daily by the scheduler |
| `CHESS_RATE_LIMIT_CREATE` | 10 | `POST /analyses` per minute per IP |
| `CHESS_RATE_LIMIT_POLL` | 120 | Polling requests per minute per IP |
| `CHESS_CHESSCOM_MONTHS` | 1 | Months of Chess.com archives searched |
| `CHESS_CHESSCOM_MAX_GAMES` | 20 | Games listed per Chess.com lookup |
| `CHESS_CHESSCOM_CACHE_TTL` | 3600 | Seconds Chess.com responses are cached |
| `CHESS_RATE_LIMIT_CHESSCOM` | 30 | Chess.com lookup requests per minute per IP |

### Chess.com

The Chess.com tab uses the official [Published-Data API](https://www.chess.com/news/view/published-data-api).
It is read-only and anonymous – there is no SSO/OAuth, so "connecting your
account" simply means entering your username or a `chess.com/member/{name}`
link. Only public games of the last month are listed, and only standard chess
(variants are filtered out). Chess.com links pasted into the general input are
rejected with a hint to use the tab or paste the PGN.

Scaling: workers are stateless, so `docker compose up -d --scale worker=4`
works. Keep `workers × CHESS_ENGINE_THREADS` below the number of CPU cores and
give each worker its own hash budget (`CHESS_ENGINE_HASH`). MultiPV (default 3,
needed for Great moves) increases analysis time by roughly 30–50 %.

## Development

The app runs in Docker; there is no need to install PHP or Node locally.

```bash
# Backend tests (in-memory SQLite, fake engine + one real-Stockfish test)
docker compose exec app php artisan test

# Static analysis and code style
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pint --test

# Frontend type check and unit tests
docker compose exec vite npm run types
docker compose exec vite npm test

# Analyze a single FEN with the real engine
docker compose exec worker php artisan chess:analyze-fen "rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1" --depth=12

# Prune old games/analyses manually
docker compose exec app php artisan chess:prune --days=30
```

## Production-ish deployment

```bash
cp .env.example .env   # set APP_ENV=production, APP_DEBUG=false, APP_KEY, APP_URL, DB/REDIS credentials
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml up -d
```

The production file builds a separate nginx image with the compiled frontend
and does not mount the source tree.

## Project layout

```
app/
  Contracts/        EngineInterface, ChessRulesInterface, GameImporter
  Services/
    Analysis/       PositionAnalyzer, WinChance, MoveClassifier, AccuracyCalculator, OpeningDetector
    Chess/          PChessRules, PgnReader
    Engine/         StockfishEngine, UciParser
    Import/         ImporterManager, LichessImporter, ChessComClient, ChessComImporter, PgnImporter
  Jobs/             AnalyzeGameJob
database/data/openings/   lichess-org/chess-openings TSVs (CC0)
resources/js/pages/       Home.tsx, Analysis.tsx
docs/DECISIONS.md         Choices and deviations from the spec
```

## Licenses and data

- Opening data: [lichess-org/chess-openings](https://github.com/lichess-org/chess-openings) (CC0).
- Stockfish is GPLv3; the binary is downloaded from the official release and
  checksum-verified in the Docker build. This application talks to it over UCI
  as a separate process.
