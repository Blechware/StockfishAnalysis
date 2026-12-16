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

/**
 * Position of a board square in percent (top-left corner), respecting the
 * board orientation. Returns null for invalid squares.
 */
export function squarePosition(square: string, orientation: 'white' | 'black'): { left: number; top: number } | null {
    if (!/^[a-h][1-8]$/.test(square)) {
        return null;
    }

    const file = square.charCodeAt(0) - 97;
    const rank = Number(square[1]) - 1;

    const column = orientation === 'white' ? file : 7 - file;
    const row = orientation === 'white' ? 7 - rank : rank;

    return { left: column * 12.5, top: row * 12.5 };
}

export const classificationStyles: Record<
    MoveClassification,
    { className: string; boardColor: string; badgeColor: string }
> = {
    brilliant: {
        className: 'text-cyan-600 dark:text-cyan-400',
        boardColor: 'rgba(6, 182, 212, 0.5)',
        badgeColor: '#0891b2',
    },
    great: {
        className: 'text-sky-600 dark:text-sky-400',
        boardColor: 'rgba(14, 165, 233, 0.45)',
        badgeColor: '#0284c7',
    },
    best: {
        className: 'text-emerald-600 dark:text-emerald-400',
        boardColor: 'rgba(16, 185, 129, 0.45)',
        badgeColor: '#059669',
    },
    good: {
        className: 'text-slate-500 dark:text-slate-400',
        boardColor: 'rgba(100, 116, 139, 0.35)',
        badgeColor: '#475569',
    },
    inaccuracy: {
        className: 'text-amber-600 dark:text-amber-400',
        boardColor: 'rgba(245, 158, 11, 0.45)',
        badgeColor: '#d97706',
    },
    mistake: {
        className: 'text-orange-600 dark:text-orange-400',
        boardColor: 'rgba(249, 115, 22, 0.5)',
        badgeColor: '#ea580c',
    },
    blunder: {
        className: 'text-red-600 dark:text-red-400',
        boardColor: 'rgba(239, 68, 68, 0.5)',
        badgeColor: '#dc2626',
    },
};
