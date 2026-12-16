<?php

namespace App\Contracts;

use App\Exceptions\InvalidGameException;
use App\ValueObjects\ParsedGame;

/**
 * Chess rules/move handling. Never hand-rolled move generation: the
 * implementation delegates to a maintained chess library.
 */
interface ChessRulesInterface
{
    /**
     * Parse a PGN into a validated game with a FEN for every ply.
     *
     * @throws InvalidGameException
     */
    public function parsePgn(string $pgn): ParsedGame;

    /**
     * Extended position description (first four FEN fields): placement,
     * side to move, castling rights, en passant square.
     */
    public function epd(string $fen): string;

    /**
     * Validate a FEN and return the side to move ("w" or "b").
     *
     * @throws InvalidGameException
     */
    public function sideToMove(string $fen): string;

    /**
     * Convert a UCI move into SAN for the given position (null if illegal).
     */
    public function sanForMove(string $fen, string $uci): ?string;

    /**
     * Material of one side in centipawns (pawns 100 … queen 900, king 0).
     *
     * @param  string  $color  "w" or "b"
     */
    public function materialFor(string $fen, string $color): int;

    /**
     * Apply a UCI move and return the resulting FEN (null if illegal).
     */
    public function applyMove(string $fen, string $uci): ?string;
}
