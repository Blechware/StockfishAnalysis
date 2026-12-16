import ClassificationBadge from '@/components/ClassificationBadge';
import type { AnalysisPosition } from '@/types';
import { moveNumber } from '@/lib/chess';
import { summaryCategory, type SummaryCategory } from '@/lib/classification';

interface MoveListProps {
    positions: AnalysisPosition[];
    currentPly: number;
    onSelect: (ply: number) => void;
    /** Summary category selected in the donut chart; others are dimmed. */
    highlight?: SummaryCategory | null;
    className?: string;
}

export default function MoveList({ positions, currentPly, onSelect, highlight = null, className = '' }: MoveListProps) {
    const byPly = new Map(positions.map((position) => [position.ply, position]));
    const moves = positions.filter((position) => position.ply > 0);
    const current = byPly.get(currentPly);

    const rows: { number: number; white?: AnalysisPosition; black?: AnalysisPosition }[] = [];

    for (const move of moves) {
        const number = moveNumber(move.ply);
        let row = rows.find((entry) => entry.number === number);

        if (row === undefined) {
            row = { number };
            rows.push(row);
        }

        if (move.ply % 2 === 1) {
            row.white = move;
        } else {
            row.black = move;
        }
    }

    function renderMove(move: AnalysisPosition | undefined) {
        if (move === undefined) {
            return <span aria-hidden />;
        }

        const isCurrent = move.ply === currentPly;
        const pending = move.win_chance === null;
        const bestAlternative =
            move.ply > 0 && byPly.get(move.ply - 1)?.best_move_san !== undefined
                ? byPly.get(move.ply - 1)?.best_move_san
                : move.best_move_san;

        const matchesHighlight = highlight === null || move.classification === null || summaryCategory(move.classification) === highlight;
        const dimmed = highlight !== null && move.classification !== null && !matchesHighlight;

        return (
            <button
                type="button"
                onClick={() => onSelect(move.ply)}
                aria-current={isCurrent ? 'step' : undefined}
                data-current={isCurrent}
                className={`group flex min-w-0 flex-col rounded-xl px-2 py-1 text-left transition ${
                    isCurrent
                        ? 'bg-primary/12 ring-1 ring-primary/40'
                        : 'hover:bg-elevated'
                } ${dimmed ? 'opacity-35' : ''}`}
            >
                <span className="flex min-w-0 items-center gap-1.5">
                    <span className={`font-mono text-sm tabular-nums ${isCurrent ? 'font-semibold text-ink' : 'text-ink/90'}`}>
                        {move.move_san}
                    </span>
                    {move.classification !== null ? (
                        <ClassificationBadge classification={move.classification} />
                    ) : pending ? (
                        <span
                            aria-label="Not analyzed yet"
                            className="h-3 w-6 animate-pulse rounded-full bg-line"
                        />
                    ) : null}
                </span>
                {bestAlternative !== null && bestAlternative !== move.move_san && (
                    <span className="truncate font-mono text-[10px] leading-tight text-muted">
                        best {bestAlternative}
                    </span>
                )}
            </button>
        );
    }

    return (
        <div
            className={`flex h-full min-h-0 flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-sm ${className}`}
        >
            <div className="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 className="text-sm font-bold tracking-wide text-ink uppercase">Moves</h2>
                <span className="font-mono text-[11px] text-muted tabular-nums">
                    {current?.depth_reached != null ? `depth ${current.depth_reached}` : 'depth –'}
                </span>
            </div>

            <div className="scrollbar-thin min-h-0 flex-1 overflow-y-auto p-2" data-move-list>
                {rows.map((row) => (
                    <div
                        key={row.number}
                        className="grid grid-cols-[2.25rem_minmax(0,1fr)_minmax(0,1fr)] items-start gap-1 rounded-xl px-1 py-0.5"
                    >
                        <span className="pt-1.5 text-right font-mono text-[11px] text-muted tabular-nums">
                            {row.number}.
                        </span>
                        {renderMove(row.white)}
                        {renderMove(row.black)}
                    </div>
                ))}

                {moves.length === 0 && (
                    <p className="px-3 py-8 text-center text-sm text-muted">Moves will appear here.</p>
                )}
            </div>

            <div className="border-t border-line px-4 py-2.5 text-xs text-muted">
                Engine best:{' '}
                {current?.best_move_san != null ? (
                    <span className="font-mono font-semibold text-primary">{current.best_move_san}</span>
                ) : (
                    '–'
                )}
            </div>
        </div>
    );
}
