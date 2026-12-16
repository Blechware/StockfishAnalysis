<?php

namespace Tests\Unit;

use App\Services\Engine\UciParser;
use PHPUnit\Framework\TestCase;

class UciParserTest extends TestCase
{
    public function test_parses_cp_info_line(): void
    {
        $line = 'info depth 12 seldepth 18 multipv 1 score cp 31 nodes 12345 nps 1000 pv e2e4 e7e5 g1f3';

        $info = UciParser::parseInfoLine($line);

        $this->assertNotNull($info);
        $this->assertSame(12, $info['depth']);
        $this->assertSame(1, $info['multipv']);
        $this->assertSame(31, $info['cp']);
        $this->assertNull($info['mate']);
        $this->assertSame(['e2e4', 'e7e5', 'g1f3'], $info['pv']);
    }

    public function test_parses_mate_info_line(): void
    {
        $line = 'info depth 20 score mate -4 nodes 99 pv h5f7 e8d7';

        $info = UciParser::parseInfoLine($line);

        $this->assertNotNull($info);
        $this->assertSame(-4, $info['mate']);
        $this->assertNull($info['cp']);
    }

    public function test_ignores_lines_without_score(): void
    {
        $this->assertNull(UciParser::parseInfoLine('info string NNUE evaluation using big.nnue'));
        $this->assertNull(UciParser::parseInfoLine('bestmove e2e4'));
    }

    public function test_marks_bound(): void
    {
        $info = UciParser::parseInfoLine('info depth 5 score cp 0 upperbound pv e2e4');

        $this->assertNotNull($info);
        $this->assertSame('upperbound', $info['bound']);
    }

    public function test_parses_bestmove(): void
    {
        $this->assertSame('e2e4', UciParser::parseBestMove('bestmove e2e4 ponder e7e5'));
        $this->assertNull(UciParser::parseBestMove('bestmove (none)'));
        $this->assertNull(UciParser::parseBestMove('info depth 1'));
    }

    public function test_normalizes_scores_to_white_perspective(): void
    {
        [$cp, $mate] = UciParser::toWhitePerspective(120, null, 'w');
        $this->assertSame(120, $cp);
        $this->assertNull($mate);

        // Black is winning 120cp from its point of view: -120 for White.
        [$cp, $mate] = UciParser::toWhitePerspective(120, null, 'b');
        $this->assertSame(-120, $cp);

        [$cp, $mate] = UciParser::toWhitePerspective(null, 3, 'b');
        $this->assertNull($cp);
        $this->assertSame(-3, $mate);
    }
}
