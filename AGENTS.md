# Chess Game Analysis Web App – Agent Specification

You are building an MVP web application that analyzes chess games with Stockfish. Read this whole document before writing code. Where this spec says "verify", check current docs/versions yourself instead of assuming. Where something is ambiguous, pick the simplest option that keeps the architecture extensible, and note the decision in `docs/DECISIONS.md`.

---

## 1. Goal and scope

**Goal:** A user pastes a link to a game (or a PGN), chooses an analysis depth, and gets a full engine analysis: evaluation bar, best moves, move classification (inaccuracy / mistake / blunder), an evaluation graph over the whole game, and the detected opening.

**MVP scope (do this):**
- Anonymous usage, no accounts.
- Import a game by URL (Lichess first) or by pasted PGN.
- Server-side Stockfish analysis via queue jobs, user-selectable depth.
- Interactive analysis page with progressive results while the analysis is still running.
- Docker-based setup (dev and production-ish).

**Non-goals for the MVP (do NOT build, but do not block):**
- User accounts, saved libraries, history.
- Live play against the engine.
- Full Chess.com integration (design for it, see §6).
- Multi-node scaling (design for it, see §10).

---

## 2. Tech stack

| Area | Choice |
|---|---|
| Backend | Laravel (latest stable), PHP 8.3+ |
| Frontend | React + TypeScript via Inertia.js, Vite, Tailwind CSS |
| Data fetching in UI | TanStack Query (polling endpoints) |
| Database | PostgreSQL (MySQL acceptable if there is a strong reason) |
| Queue / cache | Redis (Laravel queue driver `redis`); Horizon optional |
| Engine | Stockfish (native binary, UCI protocol) |
| Tests | Pest (or PHPUnit), Vitest for frontend units |
| Packaging | Docker + docker compose |

The app is a **Laravel monolith**. Stockfish runs only inside **queue worker** containers, never inside web requests.

---

## 3. High-level flow

1. User submits a game URL or PGN plus settings (depth) on the home page.
2. Backend validates input, fetches/parses the game, stores a `Game`, creates an `Analysis` with status `queued`, dispatches `AnalyzeGameJob`, redirects to `/analysis/{uuid}`.
3. Worker runs Stockfish over every position of the game, **saving results incrementally** (per ply) and updating progress.
4. The analysis page polls a JSON endpoint (TanStack Query, `refetchInterval` while status is `queued|running`) and renders partial results as they arrive.
5. When finished, the backend computes classifications, accuracy per side and opening (see §7) and marks the analysis `completed`.

---

## 4. Data model

Use UUIDs (ULIDs are fine) as public identifiers. Anonymous access works via the unguessable URL.

**games**
- `id` (uuid), `source` (`lichess|chesscom|pgn`), `source_id` nullable, `source_url` nullable
- `pgn` (text), `white`, `black`, `result`, `headers` (json), `played_at` nullable
- `opening_eco`, `opening_name` nullable
- unique index on (`source`, `source_id`) where `source_id` is not null (dedupe imports)

**analyses**
- `id` (uuid), `game_id`
- `depth` (int), `engine_name`, `engine_version`, `settings` (json: threads, hash, multipv, …)
- `status` (`queued|running|completed|failed`), `progress` (0–100), `error` nullable
- `white_accuracy`, `black_accuracy` nullable
- `started_at`, `finished_at`, timestamps
- unique-ish key on (`game_id`, `depth`, `engine_version`): reuse an existing completed analysis instead of recomputing.

**analysis_positions** (one row per ply, ply 0 = start position)
- `analysis_id`, `ply`, `fen`
- `move_san`, `move_uci` (the move that led to this position; null for ply 0)
- `eval_cp` nullable, `eval_mate` nullable (**always from White's perspective**)
- `best_move_uci`, `best_move_san`, `pv` (json, short line), `depth_reached`
- `win_chance` (float, derived), `classification` nullable (`best|good|inaccuracy|mistake|blunder|…`)
- unique (`analysis_id`, `ply`)

**openings** (seeded reference table)
- `eco`, `name`, `pgn`, `epd` (see §7.4), indexed on `epd`

Add a scheduled command that prunes games/analyses older than a configurable retention period (default 30 days).

---

## 5. Routes / API

Inertia pages:
- `GET /` – home: input (URL or PGN), depth selector, submit
- `GET /analysis/{analysis}` – analysis page (initial props include analysis + game metadata)

JSON/API:
- `POST /analyses` – create game + analysis, returns redirect/URL
- `GET /api/analyses/{analysis}` – status, progress, accuracy, opening, and all currently available positions (or paginated by `?after_ply=`)

Apply `throttle` middleware on `POST /analyses` (per IP, configurable) and a lighter one on polling.

---

## 6. Game import

Create an interface so providers are swappable:

```php
interface GameImporter {
    public function supports(string $input): bool;
    public function import(string $input): ImportedGame; // pgn + metadata
}
```

Implementations / resolution order: `LichessImporter`, `PgnImporter`, later `ChessComImporter`.

**Lichess (MVP):** accept URLs like `https://lichess.org/{gameId}` (also with a color suffix or `/black`). Extract the 8-character game id and fetch the PGN from Lichess's game export API (verify the current endpoint and params in the Lichess API docs; request clocks/opening only if useful). Send a descriptive `User-Agent`, handle 404/429 gracefully.

**PGN paste (MVP):** validate size (e.g. max 100 KB), parse the first game only.

**Chess.com (later):** the official Published-Data API works by username and monthly archives, not reliably by single game id. For the MVP, show a clear message ("Chess.com links are not supported yet, paste the PGN instead"). Keep the `GameImporter` seam so a `ChessComImporter` can be added later. Verify current API behavior before implementing.

**Security (important – users submit arbitrary links):**
- Only allow a hard-coded allowlist of hosts (`lichess.org`, later `chess.com`). Never fetch arbitrary URLs (SSRF).
- Set HTTP timeouts and response size limits.
- Limit game length (e.g. max 300 plies) and PGN size; reject invalid/illegal games with a clear error.

---

## 7. Analysis engine and logic

### 7.1 Chess rules library
The backend needs legal-move handling to convert PGN/SAN into UCI moves and FENs. Evaluate (verify maintenance status and license) a PHP chess library such as `chesslablab/php-chess`. If no suitable PHP library exists, isolate this behind an interface (`ChessRulesInterface`) and use a small Node sidecar (chess.js) as a fallback. Do not hand-roll move generation.

### 7.2 Stockfish wrapper (`StockfishEngine implements EngineInterface`)
- Spawn with `proc_open`, communicate via UCI over stdin/stdout. **Never** pass user-controlled strings as process arguments; FEN/moves written to stdin must be generated by the app from validated game state.
- Startup: `uci` → set options (`Threads`, `Hash`, optional `MultiPV`) from config → `isready`.
- Per game: `ucinewgame`, then for each position `position fen <FEN>` → `go depth <N>` → read until `bestmove`, collecting the last `info ... score (cp|mate) ... pv ...` line.
- Reuse **one engine process per job**. Always clean up the process (finally block, kill on timeout).
- Timeouts: per-position timeout and overall job timeout (config).
- Normalize scores to **White's perspective** (UCI reports from the side to move).
- Analyze each position once: the evaluation after ply *i* is the evaluation before ply *i+1*. A game with N plies needs N+1 searches.
- Make the engine pluggable (`EngineInterface`) so tests use a fake engine and a future remote/pooled engine can replace it.

### 7.3 Move classification
Use win-probability based classification (like Lichess):
- Convert centipawns to winning chances: `wc = 2 / (1 + exp(-0.00368208 * cp)) - 1` (range −1..1); map mate scores to ±1.
- Compare the mover's winning chances before and after the move. Initial thresholds on the loss: inaccuracy ≥ 0.10, mistake ≥ 0.20, blunder ≥ 0.30 (verify against current Lichess behavior, keep thresholds in `config/chess.php`).
- Mark a move `best` if it equals the engine's best move; optionally add `good`/`excellent` labels.
- Handle mate scores explicitly (e.g. missing a forced mate, or walking into one).
- Compute per-side accuracy from average win-chance loss (document the formula you use).

Classification must be a **pure, unit-tested function** (no engine, no DB).

### 7.4 Opening detection
Seed the `openings` table from the open `lichess-org/chess-openings` dataset (verify license and format). Match the longest known opening along the game's move sequence (using an EPD/position key is more robust against transpositions than raw move prefix matching). Show ECO code + name and the ply where the game leaves theory.

---

## 8. Queue jobs

- Queue name `analysis`, job class `AnalyzeGameJob` with `$timeout`, `$tries = 1` (failures set status `failed` with an error message, no silent retries that waste CPU).
- Persist each position as soon as it is analyzed and update `progress`, so the UI can show partial results.
- Use `ShouldBeUnique` (or a lock) per analysis id.
- Jobs must be idempotent: if re-run, resume or cleanly restart without duplicate rows.
- Design note: the MVP uses **one job per game**. Keep the position-analysis step in its own class so it can later be split into chunked jobs.

---

## 9. Frontend

Stack: React + TypeScript (Inertia), Tailwind, TanStack Query. Verify and choose maintained libraries for the board (e.g. `react-chessboard`) and client-side chess logic (e.g. `chess.js`) and charting (e.g. Recharts).

**Home page**
- Input field for URL or PGN (textarea), depth selector (slider or select, e.g. 8–24, with min/max/default from server config and a hint about time cost), submit button, clear validation errors.

**Analysis page**
- Chessboard with move navigation (buttons + keyboard arrows), board flip.
- Vertical **evaluation bar** that follows the current position.
- **Move list** with classification icons/colors and the best move per position; arrow on the board for the engine's best move.
- **Evaluation graph** over the whole game; clicking a point jumps to that ply.
- Header with players, result, opening (ECO + name), accuracy per side.
- Progress indicator while `queued|running`; show partial data as it arrives; clear error state for `failed`.
- Responsive layout, dark/light friendly, accessible controls.

Polling is the MVP transport. Keep the data hook (`useAnalysis(id)`) isolated so it can later be switched to SSE/WebSockets (e.g. Laravel Reverb) without UI changes.

---

## 10. Docker and scalability

**docker compose services**
- `app` – PHP-FPM (Laravel)
- `web` – nginx
- `worker` – same app image, command `php artisan queue:work --queue=analysis` (Stockfish installed here)
- `scheduler` – `php artisan schedule:work` (pruning)
- `redis`, `db` (PostgreSQL)
- `node`/`vite` – dev only (hot reload); production builds assets in a multi-stage Dockerfile

**Stockfish in the image:** prefer pinning an official release binary (checksum-verified) over the distro package, which can be outdated. Choose the CPU build appropriate for the target (e.g. AVX2 with a fallback), configurable via build arg. Expose path via `STOCKFISH_PATH` env.

**Scalability principles (design now, implement later):**
- Web containers are stateless; all state is in DB/Redis.
- Workers scale horizontally: `docker compose up --scale worker=N`. Document recommended per-worker `Threads`/`Hash` so total CPU isn't oversubscribed.
- Engine access only via `EngineInterface`.
- Everything environment-specific lives in `.env` / `config/chess.php` (depth limits, threads, hash, timeouts, retention, rate limits).
- Dedupe/cache analyses by (game, depth, engine version).

---

## 11. Quality, tests, conventions

- Unit tests: win-chance/classification, accuracy, UCI `info` line parsing (use recorded fixtures), score normalization, opening matching, URL parsing.
- Feature tests: create-analysis flow, validation errors, rate limiting, polling endpoint. Use a **fake engine** in tests; add one optional integration test that runs real Stockfish when the binary is available (skip otherwise).
- Static analysis / style: Larastan, Pint, ESLint, TypeScript `strict`.
- Small, focused commits; README with setup (`docker compose up`), env variables and how to run tests.

---

## 12. Suggested milestones (work in this order, verify each before moving on)

1. **Skeleton:** Laravel + Inertia + React + Tailwind + Docker compose running; home page renders.
2. **Engine core:** `EngineInterface`, `StockfishEngine`, UCI parser, tests; CLI command to analyze a FEN.
3. **Import + game model:** `PgnImporter`, `LichessImporter`, chess rules library, FEN/UCI generation per ply.
4. **Analysis pipeline:** migrations, `AnalyzeGameJob`, incremental persistence, progress, API endpoint.
5. **Logic:** classification, accuracy, opening seeder + detection.
6. **UI:** analysis page (board, eval bar, move list, graph, progress, errors).
7. **Hardening:** rate limiting, input limits, pruning, error handling, README, final test pass.

**Definition of done for the MVP:** pasting a Lichess game URL, choosing a depth, and watching the analysis fill in live until completion works end to end in Docker, with passing tests and no unhandled error states.

---

## 13. Assumptions and items to verify

- PHP chess library suitability (§7.1), possibly a Node sidecar fallback.
- Current Lichess export endpoint and rate-limit behavior (§6).
- Chess.com single-game access options before implementing that importer (§6).
- Lichess classification thresholds and the accuracy formula (§7.3).
- Dataset license/format for openings (§7.4).
- Maintained React libraries for board and charts (§9).
- Record all deviations from this spec in `docs/DECISIONS.md`.
