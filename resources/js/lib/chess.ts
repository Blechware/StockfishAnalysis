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

    if (cp === 0) {
        return '0.0';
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

