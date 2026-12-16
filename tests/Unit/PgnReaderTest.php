<?php

namespace Tests\Unit;

use App\Services\Chess\PgnReader;
use PHPUnit\Framework\TestCase;

class PgnReaderTest extends TestCase
{
    public function test_reads_headers_and_main_line(): void
    {
        $pgn = <<<'PGN'
[Event "Test"]
[White "Alice"]
[Black "Bob"]
[Result "1-0"]

1. e4 e5 2. Nf3 Nc6 1-0
PGN;

        $reader = PgnReader::fromString($pgn);

        $this->assertSame('Alice', $reader->headers()['White']);
        $this->assertSame(['e4', 'e5', 'Nf3', 'Nc6'], $reader->moves());
        $this->assertSame('1-0', $reader->result());
    }

    public function test_strips_comments_variations_and_nags(): void
    {
        $pgn = <<<'PGN'
1. e4 {King's pawn} e5 $2 (2. d4 exd4) 2. Nf3?! Nc6 ; trailing comment
PGN;

        $reader = PgnReader::fromString($pgn);

        $this->assertSame(['e4', 'e5', 'Nf3', 'Nc6'], $reader->moves());
    }

    public function test_only_the_first_game_is_read(): void
    {
        $pgn = "1. e4 e5 1-0\n\n1. d4 d5 0-1";

        $reader = PgnReader::fromString($pgn);

        $this->assertSame(['e4', 'e5'], $reader->moves());
        $this->assertSame('1-0', $reader->result());
    }

    public function test_normalizes_castling_and_annotations(): void
    {
        $reader = PgnReader::fromString('1. e4 e5 2. Nf3 Nc6 3. Bc4 Bc5 4. 0-0 Nf6');

        $this->assertSame(['e4', 'e5', 'Nf3', 'Nc6', 'Bc4', 'Bc5', 'O-O', 'Nf6'], $reader->moves());
    }

    public function test_reads_fen_header(): void
    {
        $pgn = <<<'PGN'
[SetUp "1"]
[FEN "rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3 0 1"]

1... c5 2. Nf3
PGN;

        $reader = PgnReader::fromString($pgn);

        $this->assertStringStartsWith('rnbqkbnr/pppppppp/8/8/4P3', (string) $reader->startFen());
        $this->assertSame(['c5', 'Nf3'], $reader->moves());
    }
}
