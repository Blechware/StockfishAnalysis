<?php

namespace App\Services\Chess;

use App\Contracts\ChessRulesInterface;
use App\Exceptions\InvalidGameException;
use App\ValueObjects\ParsedGame;
use App\ValueObjects\PlyPosition;
use PChess\Chess\Board;
use PChess\Chess\Chess;

/**
 * ChessRulesInterface backed by p-chess/chess (MIT, maintained). Move
 * generation, legality checks and FEN serialization come from the library.
 */
final class PChessRules implements ChessRulesInterface
{
    public function parsePgn(string $pgn): ParsedGame
    {
        $maxBytes = (int) config('chess.import.max_pgn_bytes');
        if (strlen($pgn) > $maxBytes) {
            throw InvalidGameException::tooLarge(strlen($pgn), $maxBytes);
        }

        $reader = PgnReader::fromString($pgn);
        $chess = new Chess($reader->startFen() ?? Board::DEFAULT_POSITION);

        $positions = [new PlyPosition(0, $chess->fen())];
        $maxPlies = (int) config('chess.import.max_plies');

        foreach ($reader->moves() as $index => $san) {
            $ply = $index + 1;

            if ($ply > $maxPlies) {
                throw InvalidGameException::tooManyPlies($ply, $maxPlies);
            }

            $move = $chess->move($san);

            if ($move === null) {
                throw InvalidGameException::illegalMove($ply, $san);
            }

            $uci = $move->from.$move->to.($move->promotion ?? '');
            $positions[] = new PlyPosition($ply, $chess->fen(), $move->san ?? $san, $uci);

            if ($chess->gameOver()) {
                break;
            }
        }

        if (count($positions) === 1) {
            throw InvalidGameException::empty();
        }

        return new ParsedGame($reader->headers(), $positions, $reader->result());
    }

    public function epd(string $fen): string
    {
        $fields = preg_split('/\s+/', trim($fen)) ?: [];

        return implode(' ', array_slice($fields, 0, 4));
    }

    public function sideToMove(string $fen): string
    {
        $fields = preg_split('/\s+/', trim($fen)) ?: [];
        $side = $fields[1] ?? null;

        if (count($fields) < 4 || ! in_array($side, ['w', 'b'], true)) {
            throw new InvalidGameException('Malformed FEN.');
        }

        return $side;
    }

    public function sanForMove(string $fen, string $uci): ?string
    {
        $chess = new Chess($fen);

        $from = substr($uci, 0, 2);
        $to = substr($uci, 2, 2);
        $promotion = strlen($uci) > 4 ? substr($uci, 4, 1) : null;

        foreach ($chess->moves() as $move) {
            if ($move->from === $from && $move->to === $to && ($move->promotion ?? null) === $promotion) {
                return $move->san;
            }
        }

        return null;
    }

    public function materialFor(string $fen, string $color): int
    {
        $values = ['p' => 100, 'n' => 320, 'b' => 330, 'r' => 500, 'q' => 900, 'k' => 0];

        $chess = new Chess($fen);
        $material = 0;

        foreach ($chess->board as $piece) {
            if ($piece === null || $piece->getColor() !== $color) {
                continue;
            }

            $material += $values[$piece->getType()] ?? 0;
        }

        return $material;
    }

    public function applyMove(string $fen, string $uci): ?string
    {
        if (strlen($uci) < 4) {
            return null;
        }

        $chess = new Chess($fen);

        $move = $chess->move([
            'from' => substr($uci, 0, 2),
            'to' => substr($uci, 2, 2),
            'promotion' => strlen($uci) > 4 ? substr($uci, 4, 1) : null,
        ]);

        return $move === null ? null : $chess->fen();
    }
}
