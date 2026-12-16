<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'depth' => [
                'min' => (int) config('chess.depth.min'),
                'max' => (int) config('chess.depth.max'),
                'default' => (int) config('chess.depth.default'),
            ],
            'maxPgnBytes' => (int) config('chess.import.max_pgn_bytes'),
        ]);
    }
}
