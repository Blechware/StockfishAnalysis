<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Analysis depth
    |--------------------------------------------------------------------------
    |
    | The user-selectable Stockfish search depth. Deeper searches are much
    | slower; the UI shows these bounds from the server.
    |
    */
    'depth' => [
        'min' => (int) env('CHESS_DEPTH_MIN', 8),
        'max' => (int) env('CHESS_DEPTH_MAX', 24),
        'default' => (int) env('CHESS_DEPTH_DEFAULT', 14),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stockfish engine
    |--------------------------------------------------------------------------
    |
    | `binary` is the only path ever passed to proc_open(). Timeouts are in
    | seconds (per position and for the whole job).
    |
    */
    'engine' => [
        'binary' => env('STOCKFISH_PATH', '/usr/local/bin/stockfish'),
        'version' => env('STOCKFISH_VERSION', 'unknown'),
        'threads' => (int) env('CHESS_ENGINE_THREADS', 1),
        'hash' => (int) env('CHESS_ENGINE_HASH', 128),
        'multipv' => (int) env('CHESS_ENGINE_MULTIPV', 3),
        'position_timeout' => (int) env('CHESS_ENGINE_POSITION_TIMEOUT', 120),
        'job_timeout' => (int) env('CHESS_ENGINE_JOB_TIMEOUT', 3600),
        'pv_length' => (int) env('CHESS_ENGINE_PV_LENGTH', 8),
    ],

    /*
    |--------------------------------------------------------------------------
    | Move classification
    |--------------------------------------------------------------------------
    |
    | Thresholds are losses in win chance (range -1..1, so a loss can be up
    | to 2). A move is classified by the smallest threshold it reaches.
    |
    */
    'classification' => [
        'inaccuracy' => (float) env('CHESS_CLASSIFICATION_INACCURACY', 0.10),
        'mistake' => (float) env('CHESS_CLASSIFICATION_MISTAKE', 0.20),
        'blunder' => (float) env('CHESS_CLASSIFICATION_BLUNDER', 0.30),

        // A "great" move is the only move that keeps the position together:
        // the win-chance gap to the second best engine line is large.
        'great' => [
            'min_gap' => (float) env('CHESS_CLASSIFICATION_GREAT_GAP', 0.15),
        ],

        // A "brilliant" move gives up material on purpose and is still good.
        'brilliant' => [
            'min_sacrifice_cp' => (int) env('CHESS_CLASSIFICATION_BRILLIANT_SACRIFICE', 200),
            'min_win_chance_after' => (float) env('CHESS_CLASSIFICATION_BRILLIANT_WIN_CHANCE', 0.55),
            'max_pv_plies' => (int) env('CHESS_CLASSIFICATION_BRILLIANT_PV_PLIES', 8),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Analysis version
    |--------------------------------------------------------------------------
    |
    | Part of the analysis de-duplication key. Bump it whenever stored results
    | or their meaning change (e.g. new classification heuristics), so old
    | analyses are not reused.
    |
    */
    'analysis_version' => (int) env('CHESS_ANALYSIS_VERSION', 2),

    /*
    |--------------------------------------------------------------------------
    | Game import
    |--------------------------------------------------------------------------
    |
    | Only allowlisted hosts are ever fetched (SSRF protection). Response and
    | input sizes are bounded as well.
    |
    */
    'import' => [
        'max_pgn_bytes' => (int) env('CHESS_MAX_PGN_BYTES', 102400),
        'max_plies' => (int) env('CHESS_MAX_PLIES', 300),
        'allowed_hosts' => ['lichess.org', 'www.lichess.org'],
        'http_timeout' => (int) env('CHESS_IMPORT_TIMEOUT', 10),
        'max_response_bytes' => (int) env('CHESS_IMPORT_MAX_RESPONSE_BYTES', 5242880),
        'user_agent' => env('CHESS_IMPORT_USER_AGENT', 'ChessAnalysisTool/1.0 (+https://github.com/Blechware/StockfishAnalysis)'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chess.com (official Published-Data API)
    |--------------------------------------------------------------------------
    |
    | The API is read-only and needs no authentication. Games are only
    | available per player and month, so a username is required.
    |
    */
    'chesscom' => [
        'api_base' => 'https://api.chess.com/pub',
        'months' => (int) env('CHESS_CHESSCOM_MONTHS', 1),
        'max_games' => (int) env('CHESS_CHESSCOM_MAX_GAMES', 20),
        'cache_ttl' => (int) env('CHESS_CHESSCOM_CACHE_TTL', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention & rate limits
    |--------------------------------------------------------------------------
    */
    'retention' => [
        'days' => (int) env('CHESS_RETENTION_DAYS', 30),
    ],

    'rate_limits' => [
        'create_per_minute' => (int) env('CHESS_RATE_LIMIT_CREATE', 10),
        'poll_per_minute' => (int) env('CHESS_RATE_LIMIT_POLL', 120),
        'chesscom_per_minute' => (int) env('CHESS_RATE_LIMIT_CHESSCOM', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Openings reference data
    |--------------------------------------------------------------------------
    */
    'openings' => [
        'data_path' => database_path('data/openings'),
    ],

];
