<?php

namespace App\Http\Controllers;

use App\Contracts\ChessRulesInterface;
use App\Enums\AnalysisStatus;
use App\Exceptions\InvalidGameException;
use App\Http\Requests\CreateAnalysisRequest;
use App\Jobs\AnalyzeGameJob;
use App\Models\Analysis;
use App\Models\Game;
use App\Services\Import\ImporterManager;
use App\ValueObjects\ImportedGame;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class CreateAnalysisController extends Controller
{
    public function __invoke(
        CreateAnalysisRequest $request,
        ImporterManager $importers,
        ChessRulesInterface $rules,
    ): RedirectResponse {
        try {
            $imported = $importers->import((string) $request->string('input'));
            // Validate the game (legal moves, size and ply limits) before storing it.
            $rules->parsePgn($imported->pgn);
        } catch (InvalidGameException $exception) {
            throw ValidationException::withMessages(['input' => $exception->getMessage()]);
        }

        $game = $this->findOrCreateGame($imported);
        $analysis = $this->findOrCreateAnalysis($game, (int) $request->integer('depth'));

        if ($analysis->status === AnalysisStatus::Failed) {
            // Retry a previously failed analysis; the job resumes at the first
            // position without an evaluation.
            $analysis->update(['status' => AnalysisStatus::Queued, 'error' => null, 'progress' => 0]);
        }

        if ($analysis->status === AnalysisStatus::Queued) {
            AnalyzeGameJob::dispatch($analysis->id);
        }

        return redirect()->route('analysis.show', $analysis);
    }

    private function findOrCreateGame(ImportedGame $imported): Game
    {
        if ($imported->sourceId !== null) {
            $game = Game::query()
                ->where('source', $imported->source)
                ->where('source_id', $imported->sourceId)
                ->first();

            if ($game !== null) {
                return $game;
            }
        }

        return Game::create([
            'source' => $imported->source,
            'source_id' => $imported->sourceId,
            'source_url' => $imported->sourceUrl,
            'pgn' => $imported->pgn,
            'white' => $imported->white,
            'black' => $imported->black,
            'result' => $imported->result,
            'headers' => $imported->headers,
            'played_at' => $imported->playedAt,
        ]);
    }

    private function findOrCreateAnalysis(Game $game, int $depth): Analysis
    {
        $engineVersion = (string) config('chess.engine.version', 'unknown');
        $analysisVersion = (int) config('chess.analysis_version');

        $analysis = Analysis::query()
            ->where('game_id', $game->id)
            ->where('depth', $depth)
            ->where('engine_version', $engineVersion)
            ->where('analysis_version', $analysisVersion)
            ->latest()
            ->first();

        if ($analysis !== null) {
            return $analysis;
        }

        return Analysis::create([
            'game_id' => $game->id,
            'depth' => $depth,
            'engine_name' => 'Stockfish',
            'engine_version' => $engineVersion,
            'analysis_version' => $analysisVersion,
            'settings' => [
                'threads' => (int) config('chess.engine.threads'),
                'hash' => (int) config('chess.engine.hash'),
                'multipv' => (int) config('chess.engine.multipv'),
            ],
            'status' => AnalysisStatus::Queued,
        ]);
    }
}
