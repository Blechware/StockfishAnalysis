<?php

namespace App\Models;

use App\Enums\MoveClassification;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MoveClassification|null $classification
 * @property array<int, string>|null $pv
 * @property array<int, array{cp: ?int, mate: ?int, pv: list<string>, depth: int}>|null $alternatives
 * @property int $ply
 * @property string $fen
 * @property string|null $move_san
 * @property string|null $move_uci
 * @property int|null $eval_cp
 * @property int|null $eval_mate
 * @property string|null $best_move_uci
 * @property string|null $best_move_san
 * @property int|null $depth_reached
 * @property float|null $win_chance
 */
class AnalysisPosition extends Model
{
    use HasUuids;

    protected $fillable = [
        'analysis_id',
        'ply',
        'fen',
        'move_san',
        'move_uci',
        'eval_cp',
        'eval_mate',
        'best_move_uci',
        'best_move_san',
        'pv',
        'alternatives',
        'depth_reached',
        'win_chance',
        'classification',
    ];

    protected function casts(): array
    {
        return [
            'ply' => 'integer',
            'eval_cp' => 'integer',
            'eval_mate' => 'integer',
            'pv' => 'array',
            'alternatives' => 'array',
            'depth_reached' => 'integer',
            'win_chance' => 'float',
            'classification' => MoveClassification::class,
        ];
    }

    /**
     * @return BelongsTo<Analysis, $this>
     */
    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function isAnalyzed(): bool
    {
        return $this->eval_cp !== null || $this->eval_mate !== null;
    }
}
