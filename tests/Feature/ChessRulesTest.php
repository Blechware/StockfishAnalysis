<?php

namespace Tests\Feature;

use App\Contracts\ChessRulesInterface;
use App\Exceptions\InvalidGameException;
use Tests\TestCase;

class ChessRulesTest extends TestCase
{
    private ChessRulesInterface $rules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rules = app(ChessRulesInterface::class);
    }

    public function test_parses_a_pgn_into_positions_with_fens(): void
    {
        $game = $this->rules->parsePgn("[White \"A\"]\n[Black \"B\"]\n\n1. e4 e5 2. Nf3 1-0");

        $this->assertSame(3, $game->plyCount());
        $this->assertCount(4, $game->positions);
        $this->assertSame('e2e4', $game->positions[1]->moveUci);
        $this->assertSame('e4', $game->positions[1]->moveSan);
        $this->assertStringContainsString(' w KQkq ', $game->positions[0]->fen);
        $this->assertSame('A', $game->white());
    }

    public function test_rejects_illegal_moves(): void
    {
        $this->expectException(InvalidGameException::class);

        $this->rules->parsePgn('1. e4 e5 2. Qxe5');
    }

    public function test_rejects_empty_games(): void
    {
        $this->expectException(InvalidGameException::class);

        $this->rules->parsePgn('[White "A"]');
    }

    public function test_enforces_the_ply_limit(): void
    {
        config()->set('chess.import.max_plies', 2);

        $this->expectException(InvalidGameException::class);

        $this->rules->parsePgn('1. e4 e5 2. Nf3');
    }

    public function test_enforces_the_size_limit(): void
    {
        config()->set('chess.import.max_pgn_bytes', 10);

        $this->expectException(InvalidGameException::class);

        $this->rules->parsePgn('1. e4 e5 2. Nf3 Nc6');
    }

    public function test_epd_drops_move_counters(): void
    {
        $this->assertSame(
            'rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3',
            $this->rules->epd('rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3 0 1'),
        );
    }

    public function test_san_for_move(): void
    {
        $fen = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

        $this->assertSame('e4', $this->rules->sanForMove($fen, 'e2e4'));
        $this->assertNull($this->rules->sanForMove($fen, 'e2e5'));
    }

    public function test_side_to_move(): void
    {
        $this->assertSame('w', $this->rules->sideToMove('rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1'));
        $this->assertSame('b', $this->rules->sideToMove('rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR b KQkq - 0 1'));

        $this->expectException(InvalidGameException::class);
        $this->rules->sideToMove('not a fen');
    }

    public function test_material_for_counts_piece_values(): void
    {
        $start = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
        $expected = 8 * 100 + 2 * 320 + 2 * 330 + 2 * 500 + 900;

        $this->assertSame($expected, $this->rules->materialFor($start, 'w'));
        $this->assertSame($expected, $this->rules->materialFor($start, 'b'));

        // Black queen missing.
        $noBlackQueen = 'rnb1kbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
        $this->assertSame($expected - 900, $this->rules->materialFor($noBlackQueen, 'b'));
        $this->assertSame($expected, $this->rules->materialFor($noBlackQueen, 'w'));
    }

    public function test_apply_move(): void
    {
        $start = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

        $after = $this->rules->applyMove($start, 'e2e4');
        $this->assertNotNull($after);
        $this->assertStringContainsString('4P3', $after);
        $this->assertStringContainsString(' b KQkq ', $after);

        $this->assertNull($this->rules->applyMove($start, 'e2e5'));
        $this->assertNull($this->rules->applyMove($start, 'zz'));
    }
}
