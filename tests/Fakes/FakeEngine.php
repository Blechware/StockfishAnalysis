<?php

namespace Tests\Fakes;

use App\Contracts\EngineInterface;
use App\ValueObjects\EngineEvaluation;

/**
 * Deterministic engine for tests. Evaluations are returned in order; when the
 * queue is empty the default evaluation is used.
 */
final class FakeEngine implements EngineInterface
{
    /** @var list<string> */
    public array $analyzedFens = [];

    public bool $started = false;

    public bool $stopped = false;

    /** @var list<EngineEvaluation> */
    private array $queue;

    /**
     * @param  list<EngineEvaluation>  $evaluations
     */
    public function __construct(
        array $evaluations = [],
        private readonly EngineEvaluation $default = new EngineEvaluation(cp: 0, bestMoveUci: 'e2e4', depth: 10),
    ) {
        $this->queue = $evaluations;
    }

    public function name(): string
    {
        return 'Fake';
    }

    public function version(): string
    {
        return '1.0';
    }

    public function start(): void
    {
        $this->started = true;
    }

    public function analyze(string $fen, int $depth): EngineEvaluation
    {
        $this->analyzedFens[] = $fen;

        return array_shift($this->queue) ?? $this->default;
    }

    public function stop(): void
    {
        $this->stopped = true;
    }
}
