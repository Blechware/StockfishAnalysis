<?php

namespace App\Jobs;

use App\Contracts\EngineInterface;
use App\Models\Analysis;
use App\Services\Analysis\PositionAnalyzer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Analyses one game. Unique per analysis id, one attempt only: a failure
 * marks the analysis as failed instead of burning CPU on retries.
 */
final class AnalyzeGameJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public int $uniqueFor = 3600;

    public function __construct(public readonly string $analysisId)
    {
        $this->timeout = (int) config('chess.engine.job_timeout');
        $this->uniqueFor = $this->timeout + 300;
        $this->onQueue('analysis');
    }

    public function uniqueId(): string
    {
        return $this->analysisId;
    }

    public function handle(PositionAnalyzer $analyzer, EngineInterface $engine): void
    {
        $analysis = Analysis::find($this->analysisId);

        if ($analysis === null || $analysis->isFinished()) {
            return;
        }

        $analyzer->analyze($analysis, $engine);
    }

    public function failed(?Throwable $exception): void
    {
        Analysis::whereKey($this->analysisId)->update([
            'status' => 'failed',
            'error' => $exception?->getMessage() ?? 'The analysis failed for an unknown reason.',
            'finished_at' => now(),
        ]);
    }
}
