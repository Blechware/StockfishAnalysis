<?php

namespace App\Providers;

use App\Contracts\ChessRulesInterface;
use App\Contracts\EngineInterface;
use App\Services\Analysis\MoveClassifier;
use App\Services\Analysis\SpecialMoveDetector;
use App\Services\Chess\PChessRules;
use App\Services\Engine\StockfishEngine;
use App\Services\Import\ChessComImporter;
use App\Services\Import\ImporterManager;
use App\Services\Import\LichessImporter;
use App\Services\Import\PgnImporter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ChessRulesInterface::class, PChessRules::class);

        $this->app->bind(EngineInterface::class, fn () => StockfishEngine::fromConfig());

        $this->app->bind(MoveClassifier::class, fn () => MoveClassifier::fromConfig());

        $this->app->bind(SpecialMoveDetector::class, fn () => SpecialMoveDetector::fromConfig());

        $this->app->bind(ImporterManager::class, fn ($app) => new ImporterManager([
            new LichessImporter,
            $app->make(ChessComImporter::class),
            new PgnImporter,
        ]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('analyses', fn (Request $request) => Limit::perMinute(
            (int) config('chess.rate_limits.create_per_minute')
        )->by($request->ip()));

        RateLimiter::for('analysis-poll', fn (Request $request) => Limit::perMinute(
            (int) config('chess.rate_limits.poll_per_minute')
        )->by($request->ip()));

        RateLimiter::for('chesscom', fn (Request $request) => Limit::perMinute(
            (int) config('chess.rate_limits.chesscom_per_minute')
        )->by($request->ip()));
    }
}
