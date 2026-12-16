<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidGameException;
use App\Http\Controllers\Controller;
use App\Services\Import\ChessComClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChessComGamesController extends Controller
{
    public function __invoke(Request $request, ChessComClient $client): JsonResponse
    {
        $request->validate([
            'user' => ['required', 'string', 'max:255'],
        ]);

        try {
            $username = $client->normalizeUsername((string) $request->query('user'));
            $profile = $client->profile($username);
            $games = $client->recentGames($username);
        } catch (InvalidGameException $exception) {
            throw ValidationException::withMessages(['user' => $exception->getMessage()]);
        }

        return response()->json([
            'profile' => $profile,
            'games' => array_map(
                // The PGN is only needed server-side when a game is imported.
                fn (array $game): array => array_diff_key($game, ['pgn' => true]),
                $games,
            ),
        ]);
    }
}
