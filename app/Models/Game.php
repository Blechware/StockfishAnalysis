<?php

namespace App\Models;

use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory, HasUuids;

    public const SOURCE_LICHESS = 'lichess';

    public const SOURCE_CHESSCOM = 'chesscom';

    public const SOURCE_PGN = 'pgn';

    protected $fillable = [
        'source',
        'source_id',
        'source_url',
        'pgn',
        'white',
        'black',
        'result',
        'headers',
        'played_at',
        'opening_eco',
        'opening_name',
        'opening_ply',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'played_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Analysis, $this>
     */
    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }
}
