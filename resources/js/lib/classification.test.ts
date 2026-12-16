import { describe, expect, it } from 'vitest';
import {
    categoryCounts,
    firstPlyForCategory,
    percentage,
    summaryCategory,
    turningPoints,
} from './classification';
import type { AnalysisPosition, MoveClassification } from '@/types';

function position(ply: number, overrides: Partial<AnalysisPosition> = {}): AnalysisPosition {
    return {
        ply,
        fen: '8/8/8/8/8/8/8/8 w - - 0 1',
        move_san: `m${ply}`,
        move_uci: null,
        eval_cp: null,
        eval_mate: null,
        best_move_uci: null,
        best_move_san: null,
        pv: [],
        depth_reached: null,
        win_chance: null,
        classification: null,
        ...overrides,
    };
}

describe('summaryCategory', () => {
    it('keeps every classification, including brilliant and great', () => {
        const classifications: MoveClassification[] = [
            'brilliant',
            'great',
            'best',
            'good',
            'inaccuracy',
            'mistake',
            'blunder',
        ];

        for (const classification of classifications) {
            expect(summaryCategory(classification)).toBe(classification);
        }
    });
});

describe('categoryCounts', () => {
    it('splits moves per side and ignores unclassified positions', () => {
        const summary = categoryCounts([
            position(0),
            position(1, { classification: 'best' }),
            position(2, { classification: 'blunder' }),
            position(3, { classification: 'great' }),
            position(4),
            position(5, { classification: 'mistake' }),
        ]);

        expect(summary.white.total).toBe(3);
        expect(summary.white.counts.best).toBe(1);
        expect(summary.white.counts.great).toBe(1);
        expect(summary.white.counts.mistake).toBe(1);
        expect(summary.black.total).toBe(1);
        expect(summary.black.counts.blunder).toBe(1);
    });

    it('returns zeroed summaries for an empty game', () => {
        const summary = categoryCounts([]);

        expect(summary.white.total).toBe(0);
        expect(summary.black.total).toBe(0);
    });
});

describe('turningPoints', () => {
    it('ranks moves by win-chance loss from the mover perspective', () => {
        const points = turningPoints([
            position(0, { win_chance: 0.5, best_move_san: 'e4' }),
            position(1, { win_chance: 0.4, best_move_san: 'd4' }), // White loses 10
            position(2, { win_chance: 0.7, best_move_san: 'Nf3' }), // Black loses 30
            position(3, { win_chance: 0.6, best_move_san: 'c4' }), // White loses 10
        ]);

        expect(points.map((point) => point.ply)).toEqual([2, 1, 3]);
        expect(points[0].loss).toBe(30);
        expect(points[0].bestMoveSan).toBe('d4');
        expect(points[0].side).toBe('black');
    });

    it('ignores swings below the threshold and incomplete positions', () => {
        const points = turningPoints([
            position(0, { win_chance: 0.5 }),
            position(1, { win_chance: 0.47 }),
            position(2),
        ]);

        expect(points).toEqual([]);
    });

    it('respects the limit', () => {
        const positions = [position(0, { win_chance: 0 })];

        for (let ply = 1; ply <= 10; ply += 1) {
            const loss = ply % 2 === 1 ? -0.1 : 0.1;
            positions.push(position(ply, { win_chance: positions[ply - 1].win_chance! + loss }));
        }

        expect(turningPoints(positions, 3)).toHaveLength(3);
    });
});

describe('firstPlyForCategory', () => {
    it('finds the first matching move', () => {
        const positions = [
            position(0),
            position(1, { classification: 'good' }),
            position(2, { classification: 'blunder' }),
            position(3, { classification: 'blunder' }),
        ];

        expect(firstPlyForCategory(positions, 'blunder')).toBe(2);
        expect(firstPlyForCategory(positions, 'best')).toBeNull();
    });
});

describe('percentage', () => {
    it('rounds and guards against a zero total', () => {
        expect(percentage(1, 3)).toBe(33);
        expect(percentage(3, 3)).toBe(100);
        expect(percentage(0, 0)).toBe(0);
    });
});
