<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ChessComImportTest extends TestCase
{
    use RefreshDatabase;

    private const PGN = "[Event \"Live Chess\"]\n[Site \"Chess.com\"]\n[Date \"2026.12.01\"]\n[White \"Hikaru\"]\n[Black \"MagnusCarlsen\"]\n[Result \"1-0\"]\n[WhiteElo \"3200\"]\n[BlackElo \"3100\"]\n\n1. e4 e5 2. Nf3 Nc6 3. Bb5 1-0";

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'https://api.chess.com/pub/player/Hikaru' => Http::response([
                'username' => 'Hikaru',
                'name' => 'Hikaru Nakamura',
                'avatar' => 'https://images.chesscomfiles.com/avatar.png',
                'url' => 'https://www.chess.com/member/hikaru',
            ]),
            'https://api.chess.com/pub/player/Hikaru/games/archives' => Http::response([
                'archives' => [
                    'https://api.chess.com/pub/player/Hikaru/games/2026/11',
                    'https://api.chess.com/pub/player/Hikaru/games/2026/12',
                ],
            ]),
            'https://api.chess.com/pub/player/Hikaru/games/2026/12' => Http::response([
                'games' => [
                    [
                        'url' => 'https://www.chess.com/game/live/111',
                        'pgn' => self::PGN,
                        'rules' => 'chess',
                        'time_class' => 'blitz',
                        'time_control' => '180',
                        'end_time' => 1_766_000_000,
                        'white' => ['username' => 'Hikaru', 'rating' => 3200, 'result' => 'win'],
                        'black' => ['username' => 'MagnusCarlsen', 'rating' => 3100, 'result' => 'resigned'],
                    ],
                    [
                        'url' => 'https://www.chess.com/game/live/222',
                        'pgn' => self::PGN,
                        'rules' => 'chess960',
                        'end_time' => 1_766_000_100,
                        'white' => ['username' => 'Hikaru', 'rating' => 3200, 'result' => 'win'],
                        'black' => ['username' => 'MagnusCarlsen', 'rating' => 3100, 'result' => 'resigned'],
                    ],
                    [
                        // No PGN: e.g. an aborted game.
                        'url' => 'https://www.chess.com/game/live/333',
                        'rules' => 'chess',
                        'end_time' => 1_766_000_200,
                        'white' => ['username' => 'Hikaru', 'rating' => 3200, 'result' => 'win'],
                        'black' => ['username' => 'MagnusCarlsen', 'rating' => 3100, 'result' => 'abandoned'],
                    ],
                ],
            ]),
        ]);
    }

    public function test_lists_recent_standard_games_by_username(): void
    {
        $this->getJson('/api/chesscom/games?user=Hikaru')
            ->assertOk()
            ->assertJsonPath('profile.username', 'Hikaru')
            ->assertJsonPath('profile.name', 'Hikaru Nakamura')
            ->assertJsonCount(1, 'games')
            ->assertJsonPath('games.0.id', '111')
            ->assertJsonPath('games.0.import_input', 'chesscom:Hikaru:111')
            ->assertJsonPath('games.0.result', '1-0')
            ->assertJsonPath('games.0.white', 'Hikaru')
            ->assertJsonMissingPath('games.0.pgn');

        // Only the most recent month is loaded.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '2026/11'));
    }

    public function test_accepts_a_member_profile_link(): void
    {
        $this->getJson('/api/chesscom/games?user='.urlencode('https://www.chess.com/member/Hikaru'))
            ->assertOk()
            ->assertJsonPath('profile.username', 'Hikaru');
    }

    public function test_unknown_player_is_a_validation_error(): void
    {
        Http::fake([
            'https://api.chess.com/pub/player/NoSuchPlayer' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->getJson('/api/chesscom/games?user=NoSuchPlayer')
            ->assertStatus(422)
            ->assertJsonValidationErrors('user');
    }

    public function test_invalid_username_is_rejected(): void
    {
        $this->getJson('/api/chesscom/games?user='.urlencode('bad name!'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('user');
    }

    public function test_imports_a_selected_game(): void
    {
        Queue::fake();

        $response = $this->post('/analyses', [
            'input' => 'chesscom:Hikaru:111',
            'depth' => 10,
        ]);

        $analysis = Analysis::query()->firstOrFail();
        $response->assertRedirect(route('analysis.show', $analysis));

        $this->assertDatabaseHas('games', [
            'source' => 'chesscom',
            'source_id' => '111',
            'source_url' => 'https://www.chess.com/game/live/111',
            'white' => 'Hikaru',
            'black' => 'MagnusCarlsen',
        ]);
        $this->assertSame(10, $analysis->depth);
    }

    public function test_chesscom_game_links_without_username_are_rejected_with_a_hint(): void
    {
        Queue::fake();

        $this->post('/analyses', [
            'input' => 'https://www.chess.com/game/live/111',
            'depth' => 10,
        ])->assertSessionHasErrors(['input' => 'Use the Chess.com tab to pick a game by username, or paste the PGN.']);
    }

    public function test_unknown_game_reference_is_reported(): void
    {
        Queue::fake();

        $this->post('/analyses', [
            'input' => 'chesscom:Hikaru:999',
            'depth' => 10,
        ])->assertSessionHasErrors('input');
    }
}
