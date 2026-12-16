<?php

namespace App\Contracts;

use App\Exceptions\EngineException;
use App\ValueObjects\EngineEvaluation;

/**
 * UCI-capable chess engine. One instance (and one engine process) is used
 * per analysis job; call start() once and stop() in a finally block.
 */
interface EngineInterface
{
    public function name(): string;

    public function version(): string;

    /**
     * Start the engine process and configure it.
     */
    public function start(): void;

    /**
     * Analyse a position to the given depth.
     *
     * @throws EngineException
     */
    public function analyze(string $fen, int $depth): EngineEvaluation;

    /**
     * Shut the engine down and free resources. Must be safe to call twice.
     */
    public function stop(): void;
}
