<?php

namespace App\Services\Analysis;

use App\Contracts\ChessRulesInterface;
use App\Contracts\EngineInterface;
use App\Enums\AnalysisStatus;
use App\Enums\MoveClassification;
use App\Models\Analysis;
use App\Models\AnalysisPosition;
use App\ValueObjects\EngineEvaluation;
use App\ValueObjects\ParsedGame;
use App\ValueObjects\PlyPosition;

/**
 * Runs one game through the engine, persisting each position as soon as it is
 * analysed (progressive results), then classifies the moves, computes accuracy
 * and detects the opening.
 *
 * Kept separate from the job so it can later be split into chunked jobs.
 */
final class PositionAnalyzer
{
    public function __construct(
        private readonly ChessRulesInterface $rules,
        private readonly MoveClassifier $classifier,
        private readonly SpecialMoveDetector $specialDetector,
        private readonly AccuracyCalculator $accuracy,
        private readonly OpeningDetector $openingDetector,
    ) {}

    public function analyze(Analysis $analysis, EngineInterface $engine): void
    {
        $analysis->loadMissing('game');

        /** @var ParsedGame $game */
        $game = $this->rules->parsePgn($analysis->game->pgn);
        $positions = $game->positions;
        $total = count($positions);

        $this->preparePositions($analysis, $positions);

        $analysis->update([
            'status' => AnalysisStatus::Running,
            'started_at' => $analysis->started_at ?? now(),
            'error' => null,
        ]);

        $rows = $analysis->positions()->get()->keyBy('ply');
        $analyzed = $rows->filter(fn (AnalysisPosition $row) => $row->isAnalyzed())->count();

        if ($analyzed > 0) {
            $analysis->update(['progress' => $this->progress($analyzed, $total)]);
        }

        $engine->start();

        try {
            foreach ($positions as $position) {
                $row = $rows->get($position->ply);

                if ($row === null || $row->isAnalyzed()) {
                    continue;
                }

                $evaluation = $engine->analyze($position->fen, $analysis->depth);

                $row->fill([
                    'eval_cp' => $evaluation->cp,
                    'eval_mate' => $evaluation->mate,
                    'best_move_uci' => $evaluation->bestMoveUci,
                    'best_move_san' => $evaluation->bestMoveUci !== null
                        ? $this->rules->sanForMove($position->fen, $evaluation->bestMoveUci)
                        : null,
                    'pv' => $evaluation->pv,
                    'alternatives' => array_map(fn (EngineEvaluation $alternative) => [
                        'cp' => $alternative->cp,
                        'mate' => $alternative->mate,
                        'pv' => $alternative->pv,
                        'depth' => $alternative->depth,
                    ], $evaluation->alternatives),
                    'depth_reached' => $evaluation->depth,
                    'win_chance' => $evaluation->hasScore() ? $evaluation->winChance() : null,
                ])->save();

                $analyzed++;
                $analysis->update(['progress' => $this->progress($analyzed, $total)]);
            }
        } finally {
            $engine->stop();
        }

        $this->finalize($analysis, $game);

        $analysis->update([
            'status' => AnalysisStatus::Completed,
            'progress' => 100,
            'finished_at' => now(),
        ]);
    }

    /**
     * Create all position rows up front (idempotently) so the UI can show the
     * full move list immediately and a re-run can resume where it stopped.
     *
     * @param  list<PlyPosition>  $positions
     */
    private function preparePositions(Analysis $analysis, array $positions): void
    {
        $existing = $analysis->positions()->get()->keyBy('ply');

        foreach ($positions as $position) {
            $row = $existing->get($position->ply);

            if ($row === null) {
                AnalysisPosition::create([
                    'analysis_id' => $analysis->id,
                    'ply' => $position->ply,
                    'fen' => $position->fen,
                    'move_san' => $position->moveSan,
                    'move_uci' => $position->moveUci,
                ]);

                continue;
            }

            if ($row->fen !== $position->fen) {
                $row->update([
                    'fen' => $position->fen,
                    'move_san' => $position->moveSan,
                    'move_uci' => $position->moveUci,
                    'eval_cp' => null,
                    'eval_mate' => null,
                    'best_move_uci' => null,
                    'best_move_san' => null,
                    'pv' => null,
                    'depth_reached' => null,
                    'win_chance' => null,
                    'classification' => null,
                ]);
            }
        }
    }

    private function finalize(Analysis $analysis, ParsedGame $game): void
    {
        $rows = $analysis->positions()->get()->keyBy('ply');
        $whiteLosses = [];
        $blackLosses = [];

        foreach ($game->positions as $position) {
            if ($position->ply === 0) {
                continue;
            }

            $beforeRow = $rows->get($position->ply - 1);
            $before = $this->evaluationOf($beforeRow);
            $after = $this->evaluationOf($rows->get($position->ply));
            $row = $rows->get($position->ply);

            if ($row === null || $beforeRow === null || $before === null || $after === null) {
                continue;
            }

            $side = $this->rules->sideToMove($beforeRow->fen);
            $classification = $this->classifier->classify($before, $after, $row->move_uci, $side);

            $special = $this->specialDetector->detect(
                before: $before,
                after: $after,
                playedUci: $row->move_uci,
                sideToMove: $side,
                sacrificeCp: $this->sacrificeCp($beforeRow, $side),
                alternatives: $this->alternativesOf($beforeRow),
            );

            // Never call a move brilliant when it actually lost the game.
            if ($special === MoveClassification::Brilliant && $classification === MoveClassification::Blunder) {
                $special = null;
            }

            $row->update(['classification' => $special ?? $classification]);

            $loss = $this->accuracy->loss($before, $after, $side);
            if ($side === 'w') {
                $whiteLosses[] = $loss;
            } else {
                $blackLosses[] = $loss;
            }
        }

        $analysis->update([
            'white_accuracy' => $this->accuracy->fromLosses($whiteLosses),
            'black_accuracy' => $this->accuracy->fromLosses($blackLosses),
        ]);

        $opening = $this->openingDetector->detect($game);

        $analysis->game->update([
            'opening_eco' => $opening?->eco,
            'opening_name' => $opening?->name,
            'opening_ply' => $opening?->ply,
        ]);
    }

    private function evaluationOf(?AnalysisPosition $row): ?EngineEvaluation
    {
        if ($row === null || ! $row->isAnalyzed()) {
            return null;
        }

        return new EngineEvaluation(
            cp: $row->eval_cp,
            mate: $row->eval_mate,
            bestMoveUci: $row->best_move_uci,
            pv: $row->pv ?? [],
            depth: $row->depth_reached ?? 0,
        );
    }

    /**
     * Material the mover gives up along the engine's main line: own material
     * lost minus material gained from the opponent. A queen trade while
     * already up a queen therefore is no sacrifice.
     */
    private function sacrificeCp(AnalysisPosition $row, string $side): int
    {
        $opponent = $side === 'w' ? 'b' : 'w';
        $maxPlies = max(1, (int) config('chess.classification.brilliant.max_pv_plies'));

        $fen = $row->fen;
        $own = $this->rules->materialFor($fen, $side);
        $opponentMaterial = $this->rules->materialFor($fen, $opponent);

        $minOwn = $own;
        $maxOpponent = $opponentMaterial;

        foreach (array_slice($row->pv ?? [], 0, $maxPlies) as $uci) {
            $next = $this->rules->applyMove($fen, $uci);

            if ($next === null) {
                break;
            }

            $fen = $next;
            $minOwn = min($minOwn, $this->rules->materialFor($fen, $side));
            $maxOpponent = max($maxOpponent, $this->rules->materialFor($fen, $opponent));
        }

        return max(0, ($own - $minOwn) - ($maxOpponent - $opponentMaterial));
    }

    /**
     * @return list<EngineEvaluation>
     */
    private function alternativesOf(AnalysisPosition $row): array
    {
        $alternatives = $row->alternatives ?? [];

        return array_values(array_map(
            fn (array $alternative) => new EngineEvaluation(
                cp: $alternative['cp'] ?? null,
                mate: $alternative['mate'] ?? null,
                pv: $alternative['pv'] ?? [],
                depth: $alternative['depth'] ?? 0,
            ),
            $alternatives,
        ));
    }

    private function progress(int $analyzed, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        // Keep 100 for the completed status.
        return min(99, (int) floor($analyzed * 100 / $total));
    }
}
