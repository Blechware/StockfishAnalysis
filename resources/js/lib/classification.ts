import type { AnalysisPosition, MoveClassification } from '@/types';

/** Every category of the MoveClassification enum is shown in the summary. */
export type SummaryCategory = MoveClassification;

export interface CategoryMeta {
    label: string;
    symbol: string;
    color: string;
    /** Translucent background for badges on light and dark surfaces. */
    soft: string;
}

export const SUMMARY_CATEGORIES: Record<SummaryCategory, CategoryMeta> = {
    brilliant: { label: 'Brilliant', symbol: '!!', color: '#06B6D4', soft: 'rgba(6, 182, 212, 0.16)' },
    great: { label: 'Great', symbol: '!', color: '#0EA5E9', soft: 'rgba(14, 165, 233, 0.16)' },
    best: { label: 'Best', symbol: '★', color: '#10B981', soft: 'rgba(16, 185, 129, 0.14)' },
    good: { label: 'Good', symbol: '✓', color: '#3B82F6', soft: 'rgba(59, 130, 246, 0.14)' },
    inaccuracy: { label: 'Inaccuracy', symbol: '?!', color: '#F59E0B', soft: 'rgba(245, 158, 11, 0.16)' },
    mistake: { label: 'Mistake', symbol: '✕', color: '#F97316', soft: 'rgba(249, 115, 22, 0.16)' },
    blunder: { label: 'Blunder', symbol: '‼', color: '#EF4444', soft: 'rgba(239, 68, 68, 0.16)' },
};

export const SUMMARY_ORDER: SummaryCategory[] = [
    'brilliant',
    'great',
    'best',
    'good',
    'inaccuracy',
    'mistake',
    'blunder',
];

interface ClassificationMeta {
    label: string;
    symbol: string;
    color: string;
    boardColor: string;
}

export const CLASSIFICATION_META: Record<MoveClassification, ClassificationMeta> = {
    brilliant: { label: 'Brilliant', symbol: '!!', color: '#06B6D4', boardColor: 'rgba(6, 182, 212, 0.45)' },
    great: { label: 'Great', symbol: '!', color: '#0EA5E9', boardColor: 'rgba(14, 165, 233, 0.42)' },
    best: { label: 'Best', symbol: '★', color: '#10B981', boardColor: 'rgba(16, 185, 129, 0.42)' },
    good: { label: 'Good', symbol: '✓', color: '#3B82F6', boardColor: 'rgba(59, 130, 246, 0.32)' },
    inaccuracy: { label: 'Inaccuracy', symbol: '?!', color: '#F59E0B', boardColor: 'rgba(245, 158, 11, 0.42)' },
    mistake: { label: 'Mistake', symbol: '✕', color: '#F97316', boardColor: 'rgba(249, 115, 22, 0.46)' },
    blunder: { label: 'Blunder', symbol: '‼', color: '#EF4444', boardColor: 'rgba(239, 68, 68, 0.46)' },
};

export function summaryCategory(classification: MoveClassification): SummaryCategory {
    return classification;
}

export function isWhiteMove(ply: number): boolean {
    return ply % 2 === 1;
}

export type Side = 'white' | 'black';

export function sideOfPly(ply: number): Side {
    return isWhiteMove(ply) ? 'white' : 'black';
}

export type CategoryCounts = Record<SummaryCategory, number>;

export interface PlayerSummary {
    counts: CategoryCounts;
    total: number;
}

function emptyCounts(): CategoryCounts {
    return { brilliant: 0, great: 0, best: 0, good: 0, inaccuracy: 0, mistake: 0, blunder: 0 };
}

/**
 * Counts classified moves per side in every classification category.
 * Moves without a classification yet (partial analysis) are ignored.
 */
export function categoryCounts(positions: AnalysisPosition[]): Record<Side, PlayerSummary> {
    const summary: Record<Side, PlayerSummary> = {
        white: { counts: emptyCounts(), total: 0 },
        black: { counts: emptyCounts(), total: 0 },
    };

    for (const position of positions) {
        if (position.ply === 0 || position.classification === null) {
            continue;
        }

        const side = sideOfPly(position.ply);
        summary[side].counts[summaryCategory(position.classification)] += 1;
        summary[side].total += 1;
    }

    return summary;
}

export function percentage(count: number, total: number): number {
    return total === 0 ? 0 : Math.round((count / total) * 100);
}

export interface TurningPoint {
    ply: number;
    side: Side;
    san: string | null;
    classification: MoveClassification | null;
    /** Win-chance loss for the player who moved, in percentage points. */
    loss: number;
    bestMoveSan: string | null;
    evalCp: number | null;
    evalMate: number | null;
}

/**
 * The most costly moves of the game, from the mover's perspective.
 * Works on partial data: classification is optional, the win chance is not.
 */
export function turningPoints(positions: AnalysisPosition[], limit = 4): TurningPoint[] {
    const byPly = new Map(positions.map((position) => [position.ply, position]));
    const points: TurningPoint[] = [];

    for (const position of positions) {
        if (position.ply === 0 || position.win_chance === null) {
            continue;
        }

        const before = byPly.get(position.ply - 1);
        if (before === undefined || before.win_chance === null) {
            continue;
        }

        const side = sideOfPly(position.ply);
        const signedLoss = side === 'white' ? before.win_chance - position.win_chance : position.win_chance - before.win_chance;
        const loss = Math.max(0, Math.round(signedLoss * 100));

        if (loss < 8) {
            continue;
        }

        points.push({
            ply: position.ply,
            side,
            san: position.move_san,
            classification: position.classification,
            loss,
            bestMoveSan: before.best_move_san ?? position.best_move_san,
            evalCp: position.eval_cp,
            evalMate: position.eval_mate,
        });
    }

    return points.sort((a, b) => b.loss - a.loss).slice(0, limit);
}

export function analyzedPlies(positions: AnalysisPosition[]): number {
    return positions.filter((position) => position.ply > 0 && position.win_chance !== null).length;
}

export function pendingPlies(positions: AnalysisPosition[]): number {
    return positions.filter((position) => position.ply > 0 && position.win_chance === null).length;
}

/** First ply whose move belongs to the given summary category. */
export function firstPlyForCategory(positions: AnalysisPosition[], category: SummaryCategory): number | null {
    for (const position of positions) {
        if (position.ply > 0 && position.classification !== null && summaryCategory(position.classification) === category) {
            return position.ply;
        }
    }

    return null;
}
