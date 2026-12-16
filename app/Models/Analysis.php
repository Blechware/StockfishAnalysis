<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use Database\Factories\AnalysisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property AnalysisStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property float|null $white_accuracy
 * @property float|null $black_accuracy
 * @property int $progress
 * @property int $depth
 * @property string $engine_name
 * @property string $engine_version
 * @property int $analysis_version
 * @property string|null $error
 * @property array<string, mixed>|null $settings
 * @property Game $game
 * @property Collection<int, AnalysisPosition> $positions
 * @property string $id
 */
class Analysis extends Model
{
    /** @use HasFactory<AnalysisFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_id',
        'depth',
        'engine_name',
        'engine_version',
        'analysis_version',
        'settings',
        'status',
        'progress',
        'error',
        'white_accuracy',
        'black_accuracy',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'status' => AnalysisStatus::class,
            'progress' => 'integer',
            'depth' => 'integer',
            'analysis_version' => 'integer',
            'white_accuracy' => 'float',
            'black_accuracy' => 'float',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * @return HasMany<AnalysisPosition, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(AnalysisPosition::class)->orderBy('ply');
    }

    /**
     * @return HasOne<AnalysisPosition, $this>
     */
    public function lastPosition(): HasOne
    {
        return $this->hasOne(AnalysisPosition::class)->latestOfMany('ply');
    }

    public function isFinished(): bool
    {
        return $this->status->isFinished();
    }
}
