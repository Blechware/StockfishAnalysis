import { useMemo } from 'react';
import ClassificationBadge from '@/components/ClassificationBadge';
import { formatEvaluation, moveNumber } from '@/lib/chess';
import {
    SUMMARY_CATEGORIES,
    summaryCategory,
    turningPoints,
    type SummaryCategory,
} from '@/lib/classification';
import type { AnalysisPosition } from '@/types';

interface TurningPointsProps {
    positions: AnalysisPosition[];
    onSelect: (ply: number) => void;
    highlight?: SummaryCategory | null;
    className?: string;
}

export default function TurningPoints({ positions, onSelect, highlight = null, className = '' }: TurningPointsProps) {
    const points = useMemo(() => turningPoints(positions, 6), [positions]);

    return (
        <section
            className={`rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5 ${className}`}
            aria-label="Turning points"
        >
            <div className="mb-3 flex items-center justify-between gap-3">
                <h2 className="text-sm font-bold tracking-wide text-ink uppercase">Turning points</h2>
                <span className="text-[10px] font-semibold text-muted">biggest win-chance drops</span>
            </div>

            {points.length === 0 ? (
                <p className="rounded-xl border border-dashed border-line px-3 py-6 text-center text-sm text-muted">
                    No major swings yet – they appear as the analysis progresses.
                </p>
            ) : (
                <ul className="scrollbar-thin flex snap-x gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-2 lg:overflow-visible">
                    {points.map((point) => {
                        const category = point.classification !== null ? summaryCategory(point.classification) : null;
                        const meta = category !== null ? SUMMARY_CATEGORIES[category] : null;
                        const dimmed = highlight !== null && category !== null && category !== highlight;

                        return (
                            <li key={point.ply} className="min-w-56 flex-1 snap-start lg:min-w-0">
                                <button
                                    type="button"
                                    onClick={() => onSelect(point.ply)}
                                    className={`flex h-full w-full flex-col gap-1 rounded-xl border border-line bg-elevated px-3 py-2 text-left transition hover:border-primary/40 hover:bg-surface ${
                                        dimmed ? 'opacity-40' : ''
                                    }`}
                                >
                                    <span className="flex items-center gap-1.5">
                                        <span
                                            aria-hidden
                                            className={`size-2 rounded-full ${point.side === 'white' ? 'bg-white ring-1 ring-ink/30' : 'bg-[#1E1B4B] ring-1 ring-ink/40'}`}
                                        />
                                        <span className="font-mono text-xs font-semibold tabular-nums text-ink">
                                            {moveNumber(point.ply)}
                                            {point.side === 'white' ? '.' : '…'} {point.san ?? '?'}
                                        </span>
                                        {point.classification !== null ? (
                                            <ClassificationBadge classification={point.classification} className="ml-auto" />
                                        ) : (
                                            meta !== null && (
                                                <span
                                                    className="ml-auto rounded-full px-1.5 py-0.5 font-mono text-[10px] font-semibold"
                                                    style={{ color: meta.color, backgroundColor: meta.soft }}
                                                >
                                                    −{point.loss}%
                                                </span>
                                            )
                                        )}
                                    </span>
                                    <span className="flex items-center justify-between gap-2 text-[11px] text-muted">
                                        <span>
                                            Best:{' '}
                                            <span className="font-mono font-semibold text-primary">
                                                {point.bestMoveSan ?? '–'}
                                            </span>
                                        </span>
                                        <span className="font-mono tabular-nums">
                                            {formatEvaluation(point.evalCp, point.evalMate)}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}
