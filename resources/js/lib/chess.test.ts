import { describe, expect, it } from 'vitest';
import { formatEvaluation, moveNumber, squarePosition, uciSquares, winChancePercent } from './chess';

describe('winChancePercent', () => {
    it('maps -1..1 to 0..100', () => {
        expect(winChancePercent(0)).toBe(50);
        expect(winChancePercent(1)).toBe(100);
        expect(winChancePercent(-1)).toBe(0);
    });

    it('falls back to 50 for unknown values', () => {
        expect(winChancePercent(null)).toBe(50);
    });

    it('clamps out of range values', () => {
        expect(winChancePercent(2)).toBe(100);
        expect(winChancePercent(-2)).toBe(0);
    });
});

describe('formatEvaluation', () => {
    it('formats centipawns as pawns', () => {
        expect(formatEvaluation(31, null)).toBe('+0.31');
        expect(formatEvaluation(-120, null)).toBe('-1.20');
    });

    it('prefers mate scores', () => {
        expect(formatEvaluation(null, 3)).toBe('#3');
        expect(formatEvaluation(null, -2)).toBe('-#2');
    });

    it('handles missing scores', () => {
        expect(formatEvaluation(null, null)).toBe('–');
    });

    it('shows a balanced position as 0.0', () => {
        expect(formatEvaluation(0, null)).toBe('0.0');
    });
});

describe('uciSquares', () => {
    it('splits a uci move into squares', () => {
        expect(uciSquares('e2e4')).toEqual({ from: 'e2', to: 'e4' });
        expect(uciSquares('a7a8q')).toEqual({ from: 'a7', to: 'a8' });
    });

    it('returns null for missing moves', () => {
        expect(uciSquares(null)).toBeNull();
        expect(uciSquares('e2')).toBeNull();
    });
});

describe('moveNumber', () => {
    it('is 1 based', () => {
        expect(moveNumber(1)).toBe(1);
        expect(moveNumber(2)).toBe(2);
        expect(moveNumber(3)).toBe(2);
        expect(moveNumber(46)).toBe(24);
    });
});

describe('squarePosition', () => {
    it('maps squares in white orientation', () => {
        expect(squarePosition('a8', 'white')).toEqual({ left: 0, top: 0 });
        expect(squarePosition('e4', 'white')).toEqual({ left: 50, top: 50 });
        expect(squarePosition('h1', 'white')).toEqual({ left: 87.5, top: 87.5 });
    });

    it('flips the board in black orientation', () => {
        expect(squarePosition('a8', 'black')).toEqual({ left: 87.5, top: 87.5 });
        expect(squarePosition('h1', 'black')).toEqual({ left: 0, top: 0 });
    });

    it('rejects invalid squares', () => {
        expect(squarePosition('z9', 'white')).toBeNull();
        expect(squarePosition('', 'white')).toBeNull();
    });
});
