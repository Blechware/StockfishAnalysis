<?php

namespace Tests\Unit;

use App\Contracts\ChessRulesInterface;
use App\Services\Analysis\OpeningDetector;
use App\ValueObjects\DetectedOpening;
use Tests\TestCase;

class OpeningDetectorMatchTest extends TestCase
{
    public function test_returns_null_without_known_position(): void
    {
        $detector = $this->detector();

        $this->assertNull($detector->match(['a b c d', 'e f g h'], ['x y z w' => ['eco' => 'A00', 'name' => 'Test']]));
    }

    public function test_keeps_the_deepest_match(): void
    {
        $detector = $this->detector();

        $result = $detector->match(
            ['start', 'sicilian', 'open', 'deeper'],
            [
                'start' => ['eco' => 'A00', 'name' => 'Start'],
                'sicilian' => ['eco' => 'B20', 'name' => 'Sicilian Defense'],
                'open' => ['eco' => 'B33', 'name' => 'Sicilian: Open'],
            ],
        );

        $this->assertInstanceOf(DetectedOpening::class, $result);
        $this->assertSame('B33', $result->eco);
        $this->assertSame('Sicilian: Open', $result->name);
        $this->assertSame(2, $result->ply);
    }

    public function test_transposition_is_matched_by_position(): void
    {
        $detector = $this->detector();

        // Different move order, same final position.
        $result = $detector->match(
            ['pos-a', 'pos-b', 'transposed'],
            ['transposed' => ['eco' => 'D30', 'name' => 'Queen\'s Gambit Declined']],
        );

        $this->assertInstanceOf(DetectedOpening::class, $result);
        $this->assertSame('D30', $result->eco);
        $this->assertSame(2, $result->ply);
    }

    private function detector(): OpeningDetector
    {
        // The pure matcher does not touch the rules implementation.
        return new OpeningDetector(app(ChessRulesInterface::class));
    }
}
