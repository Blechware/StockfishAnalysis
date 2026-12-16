import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import DualDonutSummary from './DualDonutSummary';
import EvalBar from './EvalBar';
import EvalGraph from './EvalGraph';
import MoveList from './MoveList';
import ProgressBar from './ProgressBar';
import TurningPoints from './TurningPoints';
import type { AnalysisPosition, MoveClassification } from '@/types';

const classifications: (MoveClassification | null)[] = [
    null,
    'best',
    'good',
    'inaccuracy',
    'blunder',
    'great',
    'mistake',
    'best',
];

const positions: AnalysisPosition[] = classifications.map((classification, ply) => ({
    ply,
    fen: 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1',
    move_san: ply === 0 ? null : `m${ply}`,
    move_uci: null,
    eval_cp: 20,
    eval_mate: null,
    best_move_uci: 'e2e4',
    best_move_san: 'e4',
    pv: [],
    depth_reached: 14,
    win_chance: classification === null ? null : 0.4 - ply * 0.05,
    classification,
}));

describe('presentational smoke tests', () => {
    it('renders eval bars', () => {
        expect(renderToStaticMarkup(<EvalBar whitePercent={60} label="+0.60" />)).toContain('role="meter"');
        expect(renderToStaticMarkup(<EvalBar whitePercent={0} label="#-4" mate={-4} layout="horizontal" />)).toContain(
            'Mate in 4',
        );
    });

    it('renders progress states', () => {
        const html = renderToStaticMarkup(<ProgressBar status="running" progress={45} analyzed={18} total={40} />);
        expect(html).toContain('Analyzing move 18 of 40');
    });

    it('renders the move list with badges and best alternatives', () => {
        const html = renderToStaticMarkup(<MoveList positions={positions} currentPly={3} onSelect={() => {}} />);
        expect(html).toContain('Moves');
        expect(html).toContain('best e4');
    });

    it('renders the dual donut summary', () => {
        const html = renderToStaticMarkup(
            <DualDonutSummary positions={positions} highlight={null} onHover={() => {}} onSelect={() => {}} />,
        );
        expect(html).toContain('Move rating');
        expect(html).toContain('stroke-dasharray');
    });

    it('renders turning points', () => {
        const html = renderToStaticMarkup(<TurningPoints positions={positions} onSelect={() => {}} />);
        expect(html).toContain('Turning points');
    });

    it('renders the evaluation graph', () => {
        const html = renderToStaticMarkup(
            <EvalGraph positions={positions} currentPly={2} onSelect={() => {}} />,
        );
        expect(html).toContain('recharts');
    });
});
