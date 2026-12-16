import ClassificationIcon from '@/components/ClassificationIcon';
import type { AnalysisPosition } from '@/types';
import { classificationStyles, moveNumber } from '@/lib/chess';

interface MoveListProps {
    positions: AnalysisPosition[];
    currentPly: number;
    onSelect: (ply: number) => void;
}

export default function MoveList({ positions, currentPly, onSelect }: MoveListProps) {
    const moves = positions.filter((position) => position.ply > 0);
    const current = positions.find((position) => position.ply === currentPly);
    const rows: { number: number; white?: AnalysisPosition; black?: AnalysisPosition }[] = [];

    for (const move of moves) {
        const number = moveNumber(move.ply);
        const row = rows.find((entry) => entry.number === number);

        if (row === undefined) {
            rows.push({ number, white: move.ply % 2 === 1 ? move : undefined, black: move.ply % 2 === 0 ? move : undefined });
        } else if (move.ply % 2 === 1) {
            row.white = move;
        } else {
            row.black = move;
        }
    }

    return (
        <div className="flex h-full min-h-0 flex-col rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-center justify-between border-b border-slate-200 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:text-slate-400">
                <span>Moves</span>
                <span>Depth {current?.depth_reached ?? '–'}</span>
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto px-1 py-1" data-move-list>
                {rows.map((row) => (
                    <div key={row.number} className="flex items-center gap-1 rounded-md px-1 text-sm">
                        <span className="w-8 shrink-0 text-right font-mono text-xs text-slate-400 dark:text-slate-500">{row.number}.</span>
                        {[row.white, row.black].map((move, index) =>
                            move === undefined ? (
                                <span key={index} className="flex-1" />
                            ) : (
                                <button
                                    key={index}
                                    type="button"
                                    onClick={() => onSelect(move.ply)}
                                    data-current={move.ply === currentPly}
                                    className={`flex flex-1 items-center gap-1 rounded px-1.5 py-0.5 text-left font-mono transition-colors data-[current=true]:bg-slate-200 dark:data-[current=true]:bg-slate-700 ${
                                        move.ply === currentPly ? 'font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <span>{move.move_san}</span>
                                    {move.classification !== null && (
                                        <ClassificationIcon
                                            classification={move.classification}
                                            className={`size-3.5 shrink-0 ${classificationStyles[move.classification].className}`}
                                        />
                                    )}
                                </button>
                            ),
                        )}
                    </div>
                ))}

                {moves.length === 0 && (
                    <p className="px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">Moves will appear here.</p>
                )}
            </div>

            <div className="border-t border-slate-200 px-3 py-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                {current?.best_move_san !== null && current?.best_move_san !== undefined ? (
                    <span>
                        Engine best: <span className="font-mono font-semibold text-emerald-600 dark:text-emerald-400">{current.best_move_san}</span>
                    </span>
                ) : (
                    <span>Engine best: –</span>
                )}
            </div>
        </div>
    );
}
