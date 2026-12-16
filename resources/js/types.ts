export type AnalysisStatus = 'queued' | 'running' | 'completed' | 'failed';

export type MoveClassification = 'best' | 'good' | 'inaccuracy' | 'mistake' | 'blunder';

export interface AnalysisPosition {
    ply: number;
    fen: string;
    move_san: string | null;
    move_uci: string | null;
    eval_cp: number | null;
    eval_mate: number | null;
    best_move_uci: string | null;
    best_move_san: string | null;
    pv: string[];
    depth_reached: number | null;
    win_chance: number | null;
    classification: MoveClassification | null;
}

export interface AnalysisGame {
    white: string | null;
    black: string | null;
    result: string | null;
    source: string;
    source_url: string | null;
    opening: {
        eco: string | null;
        name: string | null;
        ply: number | null;
    };
    headers: Record<string, string>;
}

export interface Analysis {
    id: string;
    status: AnalysisStatus;
    progress: number;
    depth: number;
    engine: {
        name: string;
        version: string;
    };
    error: string | null;
    accuracy: {
        white: number | null;
        black: number | null;
    };
    started_at: string | null;
    finished_at: string | null;
    game: AnalysisGame;
    positions: AnalysisPosition[];
}

export interface DepthSettings {
    min: number;
    max: number;
    default: number;
}
