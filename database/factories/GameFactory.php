<?php

namespace Database\Factories;

use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    protected $model = Game::class;

    public function definition(): array
    {
        return [
            'source' => Game::SOURCE_PGN,
            'source_id' => null,
            'source_url' => null,
            'pgn' => '[Event "Test game"]'."\n".'[Result "1-0"]'."\n\n".'1. e4 e5 2. Nf3 Nc6 3. Bb5 a6 1-0',
            'white' => 'Alice',
            'black' => 'Bob',
            'result' => '1-0',
            'headers' => ['Event' => 'Test game', 'Result' => '1-0'],
            'played_at' => null,
        ];
    }
}
