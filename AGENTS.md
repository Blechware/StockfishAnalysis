# Chess Game Analysis Web App – Agent Guide

A Laravel monolith that analyzes chess games with Stockfish. Read this file
before changing code. It describes the **current implementation**; the original
MVP spec is now fulfilled and extended. Keep this file, `README.md` and
`docs/DECISIONS.md` in sync when you change architecture, behaviour or defaults.
When something is ambiguous, pick the simplest option that keeps the
architecture extensible and record the choice in `docs/DECISIONS.md`.

---

## 1. What the app does

Anonymous (no accounts) users submit a game and choose an analysis depth:

- paste a **Lichess URL** or a **PGN**, or
- use the **Chess.com tab** to look up a username/profile link and pick one of
  the recent finished standard games.

The backend stores the game, queues a Stockfish analysis job, and redirects to
`/analysis/{uuid}`. While the job runs, the page polls for partial results and
shows them live. Completed analyses show:

- evaluation bar (vertical, White's perspective), evaluation graph over the game,
- best-move arrow, played move highlight and a classification icon on the board,
- move list with classification badges, engine best move and depth,
- turning points (largest win-chance drops),
- DualDonut summary (all seven move classes per side, clickable to jump/filter),
- accuracy per side, opening (ECO + name + ply left theory), player/result header,
- clear progress and failure states.

Move classifications: `brilliant`, `great`, `best`, `good`, `inaccuracy`,
`mistake`, `blunder`.

Non-goals (do not build, but don't block): user accounts/saved history, live play,
multi-node scaling. Chess.com support exists via the official Published-Data
API; there is no Chess.com OAuth/login.

---

## 2. Tech stack

| Area | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.5 in Docker (composer requires ^8.3) |
| Frontend | React 19 + TypeScript 7 (strict), Inertia 3, Vite 8, Tailwind CSS 4 |
| Data fetching | TanStack Query 5 (polling) |
| Charts / board / icons | Recharts 3, react-chessboard 5, lucide-react |
| Database | PostgreSQL 17 |
| Queue / cache / sessions | Redis |
| Engine | Stockfish 19 (pinned official release binary, UCI) |
| Chess rules | `p-chess/chess` behind `ChessRulesInterface` |
| Tests | PHPUnit 12, Vitest 5 |
| Static analysis / style | Larastan (level 5), Pint, `tsc --noEmit` |

Stockfish runs **only inside queue workers**, never in web requests.
`react-chessboard` uses its built-in MIT pieces; the frontend has no client-side
chess engine (`chess.js` was evaluated and dropped — all FENs/SAN come from the
backend).

---

## 3. High-level flow

1. `POST /analyses` (`CreateAnalysisController`) validates `input` + `depth`,
   resolves an importer, parses/validates the PGN through `ChessRulesInterface`,
   stores/reuses a `Game`, creates/reuses an `Analysis` (`queued`), dispatches
   `AnalyzeGameJob`, and redirects to `/analysis/{uuid}`.
2. `AnalyzeGameJob` (queue `analysis`) delegates to `PositionAnalyzer`:
   create all `analysis_positions` rows up front (idempotently), start one engine
   process, analyze each un-analyzed ply, and save each row immediately while
   updating `progress`.
3. After the engine loop, `finalize()` classifies moves (base + special-move
   heuristics), computes accuracy per side and detects the opening, then marks
   the analysis `completed` with progress 100.
4. `useAnalysis(id)` polls `GET /api/analyses/{id}` every 1.5 s while status is
   `queued|running`; the analysis page renders partial results.

Re-submitting the same game/depth after a failure resets the analysis to
`queued` (clearing error/progress) and re-dispatches the job; the analyzer skips
plies that already have an evaluation. Re-submitting a completed analysis reuses
it without dispatching a job.

---

## 4. Repository layout

```
app/
  Console/Commands/      AnalyzeFenCommand (chess:analyze-fen), PruneAnalysesCommand (chess:prune)
  Contracts/             ChessRulesInterface, EngineInterface, GameImporter
  Enums/                 AnalysisStatus, MoveClassification
  Exceptions/            EngineException, InvalidGameException
  Http/Controllers/      HomeController, CreateAnalysisController, AnalysisController,
                         Api/AnalysisController, Api/ChessComGamesController
  Http/Requests/         CreateAnalysisRequest
  Http/Resources/        AnalysisResource (snake_case fields, no resource wrapping)
  Jobs/                  AnalyzeGameJob
  Models/                Game, Analysis, AnalysisPosition, Opening, User (unused skeleton)
  Providers/             AppServiceProvider (bindings + rate limiters)
  Services/
    Analysis/            PositionAnalyzer, WinChance, MoveClassifier,
                         SpecialMoveDetector, AccuracyCalculator, OpeningDetector
    Chess/               PChessRules, PgnReader
    Engine/              StockfishEngine, UciParser
    Import/              ImporterManager, LichessImporter, ChessComImporter,
                         ChessComClient, PgnImporter
  ValueObjects/          ImportedGame, ParsedGame, PlyPosition, EngineEvaluation,
                         DetectedOpening
config/chess.php          all chess tunables (depth, engine, classification, import, …)
database/
  data/openings/          lichess-org/chess-openings TSV files (CC0)
  migrations/             games, analyses, analysis_positions, openings + multipv/version
  seeders/OpeningSeeder.php
resources/
  css/app.css             Tailwind 4 entry, design tokens, base styles
  js/pages/               Home.tsx, Analysis.tsx
  js/components/          Board, EvalBar, EvalGraph, DualDonutSummary, TurningPoints,
                          MoveList, ProgressBar, Layout, ThemeToggle,
                          ClassificationBadge, ClassificationIcon
  js/hooks/               useAnalysis, useChessComGames, useTheme
  js/lib/                 chess.ts, classification.ts (+ tests)
  js/types.ts             shared API/frontend types
  views/app.blade.php     theme bootstrap script + Google Fonts
docker/php, docker/nginx  php.ini/entrypoint, nginx config
tests/Fakes/FakeEngine.php  fake engine for feature/unit tests
docs/DECISIONS.md         deviations and design decisions
```

---

## 5. Data model

UUIDs as public IDs; anonymous access relies on unguessable analysis URLs.

**games**
- `id` (uuid), `source` (`lichess|chesscom|pgn`), `source_id` nullable,
  `source_url` nullable
- `pgn` (longText), `white`, `black`, `result`, `headers` (json), `played_at`
- `opening_eco`, `opening_name`, `opening_ply` nullable (last matched theory ply)
- unique (`source`, `source_id`) — dedupes imports; `source_id` is null for PGN

**analyses**
- `id` (uuid), `game_id`, `depth`
- `engine_name`, `engine_version`, `analysis_version` (default 2)
- `settings` (json: threads, hash, multipv), `status`
  (`queued|running|completed|failed`), `progress` (0–100), `error`
- `white_accuracy`, `black_accuracy` nullable
- `started_at`, `finished_at`, timestamps
- reuse lookup key: (`game_id`, `depth`, `engine_version`, `analysis_version`)
  — bump `analysis_version` whenever stored results/classification heuristics
  change meaning.

**analysis_positions** (one row per ply; ply 0 = start position)
- `analysis_id`, `ply`, `fen`
- `move_san`, `move_uci` (move leading to this position; null for ply 0)
- `eval_cp`, `eval_mate` nullable (**always White's perspective**)
- `best_move_uci`, `best_move_san`, `pv` (json, short line)
- `alternatives` (json, MultiPV lines 2..n: `{cp, mate, pv, depth}`)
- `depth_reached`, `win_chance` (float derived), `classification` nullable
- unique (`analysis_id`, `ply`)

**openings** (seeded reference data)
- `eco`, `name`, `pgn`, `epd`, indexed on `epd`

`chess:prune` deletes games older than `chess.retention.days` (default 30);
analyses/positions cascade. Scheduled daily in `routes/console.php`.

---

## 6. Routes and rate limits

Inertia pages:
- `GET /` — `HomeController`: input tab (link/PGN) + Chess.com tab, depth
  selector (bounds copied from config), `maxPgnBytes`.
- `GET /analysis/{analysis}` — `AnalysisController`: analysis + game + positions
  rendered via `AnalysisResource` as initial props.

Web form / JSON:
- `POST /analyses` — `CreateAnalysisController` (`throttle:analyses`,
  `CHESS_RATE_LIMIT_CREATE`, default 10/min/IP). Validation errors are Inertia
  validation errors; returns redirect to the analysis page.
- `GET /api/analyses/{analysis}` — `Api\AnalysisController`
  (`throttle:analysis-poll`, `CHESS_RATE_LIMIT_POLL`, default 120/min/IP).
  Supports `?after_ply=N`; returns status, progress, accuracies, opening, game
  metadata and positions (without `alternatives`).
- `GET /api/chesscom/games?user=...` — `Api\ChessComGamesController`
  (`throttle:chesscom`, `CHESS_RATE_LIMIT_CHESSCOM`, default 30/min/IP).
  Returns `{profile, games}` without PGNs.

Accepts usernames or `https://www.chess.com/member/{name}` links. Rate limiters
are registered in `AppServiceProvider`; `JsonResource::withoutWrapping()` is on.

---

## 7. Game import and security

`ImporterManager` checks importers in order: `LichessImporter`,
`ChessComImporter`, `PgnImporter`. Contract:

```php
interface GameImporter {
    public function supports(string $input): bool;
    public function import(string $input): ImportedGame;
}
```

- **Lichess:** allowlisted hosts (`lichess.org`, `www.lichess.org`), strict
  8-char game id in URL path, fetches
  `https://lichess.org/game/export/{id}?clocks=false&evals=false&opening=true`
  with User-Agent, HTTP timeout and response-size limit. Handles 404/429 clearly.
  Returns `source=lichess`, `source_id=gameId`.
- **PGN paste:** any non-URL input; max `chess.import.max_pgn_bytes` (100 KB);
  `PgnReader` parses only the first game's main line (tags, comments,
  variations, NAGs, annotations) and replays SAN through the rules library to
  validate legality; max `chess.import.max_plies` (300).
- **Chess.com:** official Published-Data API only (`https://api.chess.com/pub/`,
  prefix-checked on every request, including archive URLs returned by the API).
  Games are per player/month, so `ChessComGamesController` lists recent finished
  standard-chess games (`rules === 'chess'`) from the latest month(s) (default 1,
  max 20 games), newest first. The browser receives a reference
  `chesscom:{username}:{gameId}`; `ChessComImporter` re-fetches the cached
  archive and finds the game by id. Responses cached `CHESS_CHESSCOM_CACHE_TTL`
  seconds. Pasting a raw Chess.com link into the main input gives a message to
  use the Chess.com tab or paste the PGN.
- **SSRF/size limits:** never fetch arbitrary hosts; requests bounded by
  timeouts and `max_response_bytes` (5 MB, large monthly archives). Invalid or
  illegal games raise `InvalidGameException` and surface as validation errors.

`ChessRulesInterface` (`PChessRules` wrapping `p-chess/chess`) supplies legal
move handling, SAN conversion, FEN application, EPD keys, side-to-move and
material calculation. Do not hand-roll move generation.

---

## 8. Engine and analysis pipeline

`StockfishEngine implements EngineInterface` (`app/Services/Engine/StockfishEngine.php`):
- spawns the configured binary with `proc_open` and talks UCI over pipes; FENs
  are validated (no line breaks, valid side-to-move) before being written to
  stdin; binary path comes from config only.
- `start()`: `uci`, reads `id name`/`uciok`, sets `Threads`, `Hash` and (when
  `> 1`) `MultiPV`, sends `isready` and waits for `readyok`.
- `analyze(fen, depth)`: `position fen …`, `go depth N`; reads until `bestmove`.
  Ignores `info` lines with `upperbound`/`lowerbound`; collects the last score
  per MultiPV slot; primary line becomes the result, lines 2..n become
  `alternatives`. PVs are truncated to `engine.pv_length` (8).
- Normalizes `cp`/`mate` to White's perspective via `UciParser`; timeout per
  position (`engine.position_timeout`). Job timeout `engine.job_timeout`.
- One engine process per job; `PositionAnalyzer` always calls `stop()` in a
  `finally` block. Tests use `FakeEngine` (bound in tests) and one optional
  real-binary integration test (skipped if Stockfish is absent).

`PositionAnalyzer`:
- Creates all position rows (FEN, SAN, UCI) up front so the move list is
  complete immediately; updates a row if the FEN ever changed.
- Skips already-evaluated plies (resumable / idempotent).
- After each engine result saves `eval_cp`, `eval_mate`, `best_move_*`, `pv`,
  `alternatives`, `depth_reached`, `win_chance`, then updates `progress`
  (`floor(analyzed * 100 / total)` capped at 99; finalization sets 100).
- `finalize()` classifies moves, stores accuracies, detects the opening and
  updates the game's opening columns.

---

## 9. Chess logic (pure, unit-tested)

- **Win chance** (`WinChance`): `wc = 2 / (1 + exp(-0.00368208 * cp)) - 1`
  (range −1..1); mate → ±1. Loss for the side that moved:
  `max(0, wcForMoverBefore - wcForMoverAfter)`.
- **Base classification** (`MoveClassifier`, pure):
  - `best` if the played move equals the engine's best move AND loss <
    inaccuracy threshold;
  - otherwise `blunder` / `mistake` / `inaccuracy` / `good` by win-chance loss
    thresholds (`CHESS_CLASSIFICATION_INACCURACY=0.10`, `MISTAKE=0.20`,
    `BLUNDER=0.30`, configurable).
  - Mate handling: missing/losing a forced mate forces at least blunder;
    walking into a forced mate is always a blunder.
- **Special moves** (`SpecialMoveDetector`, pure) on top of base classification:
  - **Brilliant:** played best move, PV-aware sacrifice (own material lost minus
    opponent material gained along the main line) ≥
    `CHESS_CLASSIFICATION_BRILLIANT_SACRIFICE` (200 cp), win chance after ≥
    `CHESS_CLASSIFICATION_BRILLIANT_WIN_CHANCE` (0.55); suppressed when the base
    classification is `blunder`.
  - **Great:** played best move and win-chance gap to the second MultiPV line
    ≥ `CHESS_CLASSIFICATION_GREAT_GAP` (0.15).
  - Precedence: brilliant > great > best > loss-based classification.
  - MultiPV (default 3) is required for Great; setting
    `CHESS_ENGINE_MULTIPV=1` disables Great but keeps the rest working and is
    ~30–50 % faster.
- **Accuracy** (`AccuracyCalculator`): per move loss converted to percentage
  points (`loss * 50`), side accuracy =
  `clamp(100 - average(lossPercent), 0, 100)` rounded to 1 decimal; no losses →
  100.0. (Deviation from Lichess curve documented in `DECISIONS.md`.)
- **Opening detection** (`OpeningDetector`): deepest position whose EPD (first
  four FEN fields) matches the seeded `lichess-org/chess-openings` dataset
  (CC0, TSVs under `database/data/openings/`, seeded by `OpeningSeeder`).
  Transposition-aware; stores `opening_eco`, `opening_name`, `opening_ply`.
- Classification must stay pure and unit-tested (no engine/DB). If you change
  heuristics, bump `CHESS_ANALYSIS_VERSION` / `config('chess.analysis_version')`
  so old analyses are not reused.

---

## 10. Queue jobs and CLI

- `AnalyzeGameJob`: queue `analysis`, `ShouldBeUnique` per analysis id (lock up
  to job timeout + 300 s), `$tries = 1`, timeout from `engine.job_timeout`.
  `failed()` marks the analysis `failed` with the error message and
  `finished_at`.
- `PositionAnalyzer` holds the position loop so it can later be split into
  chunked jobs.
- CLI: `php artisan chess:analyze-fen "<FEN>" --depth=12` (real engine debug),
  `php artisan chess:prune [--days=N]` (scheduled daily).

---

## 11. Frontend

Pages (`resources/js/pages/`):
- **Home.tsx:** tab switch "Link or PGN" / "Chess.com"; link/PGN textarea with
  client-visible server limit, depth range slider with min/max/default from
  server props and time hint, Inertia `useForm` posting to `/analyses`;
  Chess.com tab looks up games via `useChessComGames` and posts the game's
  `import_input`. Clear field errors (role=alert).
- **Analysis.tsx:** header card (opening badge, players/result, depth/engine,
  accuracy badges, progress or error alert + retry), two-column desktop layout:
  board card (EvalBar vertical, horizontal on mobile; board; first/prev/next/last,
  flip, best-move toggle; keyboard ←/→/Home/End; move label + depth), turning
  points, game momentum graph, DualDonutSummary. Mobile tabs: Moves / Graph /
  Summary. MoveList is sticky on desktop.

Components (`resources/js/components/`):
- `Layout.tsx`: sticky header (`bg-surface/85` like highlighted cards, backdrop
  blur), brand link, nav badge (`bg-page`), `ThemeToggle` **in the header only**
  (not on the analysis page), footer.
- `Board.tsx`: read-only react-chessboard; best-move arrow; highlights origin
  square (ring) and destination square using classification `boardColor`; shows
  a round `ClassificationIcon` badge on the destination square.
- `ClassificationBadge.tsx`: circular (`size-[18px] shrink-0 rounded-full p-0`)
  symbol badge when icon-only; with `withLabel` it becomes a pill with label.
- `ClassificationIcon.tsx`: lucide icons per class (Sparkles, Zap, Star, Check,
  TriangleAlert, X, OctagonX); Star is filled.
- `EvalBar`, `EvalGraph` (Recharts, click-to-jump, highlighted category dots),
  `MoveList` (classification badges, best alternative, highlight filtering),
  `TurningPoints` (top win-chance drops, clickable cards), `ProgressBar`.
- `DualDonutSummary`: two SVG donuts (White/Black) with rounded segment ends
  (`strokeLinecap="round"`), category legend chips (colored circular symbol
  badges), hover filter, click to jump to first ply of a category.

Data hooks: `useAnalysis(id, initialData)` is the **only** data source for the
analysis page (polling interval live while queued/running); switching to
SSE/WebSockets only changes this hook. `useChessComGames(user)` caches lookups.

Design system (`resources/css/app.css`, Tailwind v4, no JS config):
- Dark mode: `.dark` class on `<html>`, `@custom-variant dark (&:where(.dark, .dark *))`.
- Theme persisted in `localStorage` key `knightly-theme`; inline script in
  `app.blade.php` applies it before first paint; OS preference fallback.
- Tokens (CSS variables mapped with `@theme inline`):
  - Light: `page #e9eef5`, `tint #dbe4ff`, `surface #ffffff`,
    `elevated #f1f5f9`, `line #c3cfef`, `ink #1e1b4b`, `muted #64748b`,
    `primary #4f46e5`, `primary-hover #4338ca`. (`page` is intentionally darker
    than white `surface`; `elevated` sits between for inset controls inside
    cards; borders are strong enough to delineate cards.)
  - Dark: `page #111322`, `tint #1b1e36`, `surface #1b1e36`,
    `elevated #25294a`, `line #25294a`, `ink #f1f5f9`, `muted #94a3b8`,
    `primary #818cf8`, `primary-hover #a5b4fc`.
  - Board squares: light `#F4F7F0`, dark `#769656`.
- Fonts from Google Fonts: Nunito (headings), Plus Jakarta Sans (UI),
  JetBrains Mono (notation/evals, tabular numerals). Use design tokens instead
  of hard-coded colours; keep accessibility (labels, focus rings, keyboard nav,
  light/dark parity).

---

## 12. Configuration

Everything chess-specific lives in `config/chess.php` and is env-driven; the
full table is in `README.md`. Key knobs:
- `CHESS_DEPTH_MIN/MAX/DEFAULT` (8/24/14), `STOCKFISH_PATH`,
  `STOCKFISH_VERSION` (`sf_19`, used in dedupe key).
- `CHESS_ENGINE_THREADS` (1), `HASH` (128), `MULTIPV` (3),
  `POSITION_TIMEOUT` (120), `JOB_TIMEOUT` (3600), `PV_LENGTH` (8).
- Classification thresholds and brilliant/great parameters (see §9) plus
  `CHESS_ANALYSIS_VERSION` (2).
- Import: max PGN bytes (100 KB), max plies (300), allowlisted hosts, HTTP
  timeout, max response bytes (5 MB), User-Agent.
- Chess.com: months (1), max games (20), cache TTL (3600 s).
- Retention days (30) and rate limits (create 10/min, poll 120/min, chesscom
  30/min).
- `openings.data_path` (not env-driven) defaults to `database/data/openings`.

---

## 13. Docker and development

Docker is the supported dev environment (no local PHP/Node needed):
- Dev compose services: `init` (one-shot migrate + seed), `app` (PHP-FPM),
  `web` (nginx :8080), `worker` (queue `analysis`), `scheduler`, `vite`
  (node:22-alpine, :5173 hot reload), `db` (Postgres 17), `redis`.
  Source is bind-mounted; `vendor`, `storage`, `bootstrap/cache` are volumes.
  Dev uses a default throwaway `APP_KEY`.
- Runtime image is `php:8.5-fpm-trixie`; Stockfish 19 is downloaded from the
  official GitHub release at build time and SHA-256 verified. Node tooling runs
  on `node:22-alpine` (keep libc variant consistent with `node_modules`).
- Production compose (`docker-compose.prod.yml`) builds separate `app` and `web`
  images (compiled assets baked into nginx) and requires a real `APP_KEY`.
  Production assets are built in the multi-stage `Dockerfile`.
- Scaling: web containers are stateless; `docker compose up -d --scale worker=N`
  works. Keep `workers × CHESS_ENGINE_THREADS` within CPU budget and size
  `CHESS_ENGINE_HASH` per worker. Only scale via `EngineInterface`.

Common commands (run from repo root with the dev stack up):

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pint --test
docker compose exec vite npm run types
docker compose exec vite npm test
docker compose exec worker php artisan chess:analyze-fen "<FEN>" --depth=12
docker compose exec app php artisan chess:prune --days=30
```

---

## 14. Testing and quality conventions

- **Backend tests:** PHPUnit (not Pest). `tests/TestCase.php` forces
  `APP_ENV=testing` + in-memory SQLite / array cache / sync queue before boot so
  tests never touch the dev DB even if compose injects env vars; `withoutVite()`
  is enabled.
  - Unit: `WinChance`, `MoveClassifier`, `SpecialMoveDetector`,
    `AccuracyCalculator`, `UciParser`, `OpeningDetector::match`, `PgnReader`,
    Lichess URL `supports`.
  - Feature: `CreateAnalysisTest`, `AnalyzeGameJobTest` (progressive saves,
    resume, failure), `ChessRulesTest`, `ChessComImportTest`, `RateLimitTest`,
    `PruneAnalysesCommandTest`, `AnalysisPagesTest`, plus optional real-engine
    `StockfishIntegrationTest` (skips when binary missing).
  - Use `FakeEngine` in tests; never depend on real Stockfish for normal tests.
- **Frontend tests:** Vitest (node env) for `lib/chess`, `lib/classification`,
  `ClassificationIcon`, and a smoke render of `DualDonutSummary`.
- **Checks before finishing:** `php artisan test`, `vendor/bin/phpstan analyse`,
  `vendor/bin/pint --test`, `npm run types`, `npm test`. Keep TypeScript strict
  and Larastan level 5 clean; format PHP with Pint (Laravel preset). There is no
  ESLint config in this repo.
- **Conventions:** small focused commits; document deviations/decisions in
  `docs/DECISIONS.md`; update `README.md` for config/setup changes and this file
  for architecture/behaviour changes. Never pass user-controlled strings as
  process arguments; keep classification logic pure; keep engine access behind
  `EngineInterface` (and provider/import access behind their contracts).
