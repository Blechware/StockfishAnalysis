import type { MoveClassification } from '@/types';

export function winChancePercent(winChance: number | null): number {
    if (winChance === null || Number.isNaN(winChance)) {
        return 50;
    }

    return Math.min(100, Math.max(0, 50 + 50 * winChance));
}

export function formatEvaluation(cp: number | null, mate: number | null): string {
    if (mate !== null) {
        return mate > 0 ? `#${mate}` : `-#${Math.abs(mate)}`;
    }

    if (cp === null) {
        return '–';
    }

    const pawns = cp / 100;

    return `${pawns >= 0 ? '+' : ''}${pawns.toFixed(2)}`;
}

export function uciSquares(uci: string | null): { from: string; to: string } | null {
    if (uci === null || uci.length < 4) {
        return null;
    }

    return { from: uci.slice(0, 2), to: uci.slice(2, 4) };
}

export function moveNumber(ply: number): number {
    return Math.floor(ply / 2) + 1;
}

export const classificationStyles: Record<MoveClassification, { symbol: string; className: string }> = {
    best: { symbol: '★', className: 'text-emerald-600 dark:text-emerald-400' },
    good: { symbol: '✓', className: 'text-slate-500 dark:text-slate-400' },
    inaccuracy: { symbol: '?!', className: 'text-amber-600 dark:text-amber-400' },
    mistake: { symbol: '?', className: 'text-orange-600 dark:text-orange-400' },
    blunder: { symbol: '??', className: 'text-red-600 dark:text-red-400' },
};
