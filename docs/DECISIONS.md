# Decisions

Deviations from `AGENTS.md` and choices made where the spec was ambiguous.
Newest decisions at the bottom.

## Chess rules library

`chesslablab/php-chess` could not be installed from Packagist. We use
[`p-chess/chess`](https://packagist.org/packages/p-chess/chess) (MIT, maintained
fork of `akondas/chess.php`, PHP ^8.1) behind `ChessRulesInterface`. It provides
move generation, legality checks, SAN encoding and FEN serialization.

The library has no PGN reader, so `App\Services\Chess\PgnReader` tokenizes the
main line of the first game (tags, comments, variations, NAGs, annotations,
`0-0` castling). It does **not** generate moves: every SAN token is replayed
through the library, which validates it.

## Testing framework

PHPUnit instead of Pest: the Pest 5 release in the lock window requires
PHPUnit 13 while the Laravel 13 skeleton ships PHPUnit 12. Spec allows either.

## Accuracy formula

`winPercent = 50 + 50 * winChance` per position; per move the loss is
`max(0, winPercentBefore - winPercentAfter)` from the mover's perspective.
Side accuracy is `clamp(100 - average(loss), 0, 100)`. Documented in
`AccuracyCalculator`. Lichess uses a more elaborate per-move accuracy curve;
the thresholds stay configurable in `config/chess.php` so they can be tuned.

## Classification

- `best` when the played move equals the engine's best move *and* the loss is
  below the inaccuracy threshold.
- Otherwise `good` (default), `inaccuracy`, `mistake`, `blunder` by win-chance
  loss thresholds (0.10 / 0.20 / 0.30, configurable).
- Mate handling: losing a forced mate is at least a blunder; walking into a
  forced mate is always a blunder.

## Opening detection

- Data: `lichess-org/chess-openings` TSV files (CC0, public domain), vendored
  under `database/data/openings` and seeded into the `openings` table.
- Matching is done on EPD (first four FEN fields), so transpositions are
  detected. The deepest matching position wins.
- `games.opening_ply` was added (spec only listed `opening_eco` /
  `opening_name`) and stores the last ply that matched theory.

## Engine and version

- `StockfishEngine` is the only implementation of `EngineInterface`;
  `FakeEngine` is used in tests.
- Engine scores are normalized to White's perspective in the engine wrapper
  (`UciParser::toWhitePerspective`).
- `engine_version` for deduplication comes from `STOCKFISH_VERSION` (set to
  `sf_19` in the Docker image) because the engine only runs inside queue
  workers, never in web requests.

## Analysis persistence

- All position rows (FEN, SAN, UCI) are created before the engine runs, so the
  move list is complete immediately and the UI can render partial results.
- The job is idempotent: it skips plies that already have an evaluation, so a
  re-dispatched failed analysis resumes instead of recomputing.
- `ShouldBeUnique` per analysis id; one try; failures mark the analysis
  `failed` with the error message.

## Docker

- Runtime base is `php:8.5-fpm-trixie`. The official Stockfish 19 universal
  Linux binary needs a recent glibc; it does not run on bookworm (verified).
- Stockfish is downloaded from the official GitHub release at build time and
  verified against a pinned SHA-256.
- Vite runs in `node:22-alpine` – every Node tool (local runs included) must use
  the same libc variant, because `node_modules` contains platform binaries.
- Dev compose mounts the source; `storage/` and `bootstrap/cache/` are named
  volumes so the www-data user can write to them.
- Production compose builds two images: the app (php-fpm) and nginx with the
  compiled frontend baked in.

## Frontend redesign (Knightly)

- Tailwind v4 has no `tailwind.config.js`. `darkMode: 'class'` is implemented as
  `@custom-variant dark (&:where(.dark, .dark *))` in `resources/css/app.css`.
- The theme preference lives in `localStorage` (`knightly-theme`). An inline
  script in `app.blade.php` applies it before first paint to avoid a flash;
  `prefers-color-scheme` is the fallback when nothing is stored.
- Colour tokens (`page`, `tint`, `surface`, `elevated`, `line`, `ink`, `muted`,
  `primary`) are CSS variables mapped into Tailwind with `@theme inline`, so
  light/dark values are defined in exactly one place.
- Fonts (Nunito for headings, Plus Jakarta Sans for UI, JetBrains Mono with
  tabular numerals for notation/evals) are loaded from Google Fonts in the
  Blade template.
- The summary donut, evaluation graph markers and legends show all seven
  `MoveClassification` values (Brilliant, Great, Best, Good, Inaccuracy,
  Mistake, Blunder), each with its own colour, symbol and label.
- Board colours are `#F4F7F0`/`#769656`; pieces are react-chessboard's built-in
  MIT-licensed SVGs (no proprietary Chess.com/Lichess assets).

## Tests and environment

Docker compose injects `APP_ENV`, `DB_*`, `QUEUE_CONNECTION`, … into the
process environment, which takes precedence over `phpunit.xml`. `tests/TestCase`
forces the test values (`testing`, in-memory SQLite) before the application
boots, so tests never touch the development database.

## Frontend

- `react-chessboard` v5 (options object API), `Recharts` for the evaluation
  graph, `@tanstack/react-query` for polling.
- `useAnalysis(id)` is the only data source; switching to SSE/WebSockets later
  only changes this hook.
- `chess.js` was evaluated and dropped: all positions and SAN moves come from
  the backend, the board is read-only.

## Unused skeleton parts

The default Laravel auth scaffolding (`User` model, users migration) is left
untouched but unused – anonymous access only, per spec.

## Chess.com integration (official Published-Data API)

- No SSO/OAuth: Chess.com does not offer third-party login. The official
  PubAPI is read-only and anonymous, so "connecting an account" means entering
  the username (or a `chess.com/member/{name}` link).
- Games are only available per player and month, so the UI lists the last
  month's finished standard-chess games and the user picks one.
- The list endpoint returns an opaque reference `chesscom:{username}:{gameId}`
  per game; `POST /analyses` accepts it and `ChessComImporter` re-fetches the
  cached archive and finds the game by id. This keeps the `GameImporter`
  interface (`import(string $input)`) unchanged.
- Only `https://api.chess.com/pub/` URLs are requested, including archive URLs
  returned by the API (allowlist checked on every request).
- Responses are cached for an hour (Chess.com refreshes its data at most every
  12–24 h).
- A monthly archive of an active player can exceed 1.5 MB, so the generic
  response size limit was raised to 5 MB.

## Board annotations, Great and Brilliant

- The destination square of the played move shows the classification colour
  plus an icon badge (`lucide-react`: sparkles, zap, star, check,
  triangle-alert, x, octagon-x); the origin square is outlined. Colours come
  from `classificationStyles` in `resources/js/lib/chess.ts`, icons from
  `ClassificationIcon.tsx`.
- **Great** needs alternatives, so the engine runs with `MultiPV=3` and lines
  2..n are stored in `analysis_positions.alternatives` (JSON). Rule
  (`SpecialMoveDetector`): the played move is the engine best move and the
  win-chance gap to the second line is >= `CHESS_CLASSIFICATION_GREAT_GAP`
  (0.15). This works for attacking and defensive "only moves" alike.
- **Brilliant** is a PV-aware sacrifice heuristic: along the engine's main
  line the mover's own material loss minus the opponent's material gain must be
  >= `CHESS_CLASSIFICATION_BRILLIANT_SACRIFICE` (200cp) while the win chance
  after the move is >= `CHESS_CLASSIFICATION_BRILLIANT_WIN_CHANCE` (0.55).
  Comparing own/opponent material separately avoids flagging a queen trade
  while already up a queen. A brilliant move is never assigned when the base
  classification is a blunder.
- Precedence: brilliant > great > best > loss-based classification.
- MultiPV makes the analysis ~30-50% slower; `CHESS_ENGINE_MULTIPV=1` disables
  Great detection but keeps everything else working.
- `analysis_version` is part of the analysis de-duplication key, so bumping it
  (e.g. after heuristic changes) creates fresh analyses instead of reusing old
  results without alternatives.
