<?php

namespace App\Console\Commands;

use App\Contracts\EngineInterface;
use Illuminate\Console\Command;

class AnalyzeFenCommand extends Command
{
    protected $signature = 'chess:analyze-fen {fen : FEN of the position (quote it)} {--depth=12 : Search depth}';

    protected $description = 'Run Stockfish on a FEN and print the evaluation (developer tool)';

    public function handle(EngineInterface $engine): int
    {
        $fen = trim((string) $this->argument('fen'));
        $depth = max(1, (int) $this->option('depth'));

        $engine->start();

        try {
            $evaluation = $engine->analyze($fen, $depth);
        } finally {
            $engine->stop();
        }

        $this->table(
            ['Engine', 'Depth', 'Score', 'Best move', 'PV'],
            [[
                $engine->name().' '.$engine->version(),
                $evaluation->depth,
                $evaluation->label(),
                $evaluation->bestMoveUci ?? '-',
                implode(' ', $evaluation->pv),
            ]]
        );

        return self::SUCCESS;
    }
}
