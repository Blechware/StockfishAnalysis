<?php

namespace App\Console\Commands;

use App\Models\Game;
use Illuminate\Console\Command;

class PruneAnalysesCommand extends Command
{
    protected $signature = 'chess:prune {--days= : Retention period in days (default from config)}';

    protected $description = 'Delete games and analyses older than the retention period';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('chess.retention.days'));
        $cutoff = now()->subDays($days);

        // Analyses and positions are removed by the foreign key cascades.
        $deleted = Game::query()->where('created_at', '<', $cutoff)->delete();

        $this->info(sprintf('Pruned %d game(s) older than %d day(s).', $deleted, $days));

        return self::SUCCESS;
    }
}
