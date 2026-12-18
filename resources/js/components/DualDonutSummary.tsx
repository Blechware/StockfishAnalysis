import type { AnalysisPosition } from '@/types';
import {
    categoryCounts,
    percentage,
    SUMMARY_CATEGORIES,
    SUMMARY_ORDER,
    type PlayerSummary,
    type Side,
    type SummaryCategory,
} from '@/lib/classification';

interface DualDonutSummaryProps {
    positions: AnalysisPosition[];
    highlight: SummaryCategory | null;
    onHover: (category: SummaryCategory | null) => void;
    onSelect: (category: SummaryCategory) => void;
}

const RADIUS = 34;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;

function Donut({
    side,
    summary,
    highlight,
    onHover,
}: {
    side: Side;
    summary: PlayerSummary;
    highlight: SummaryCategory | null;
    onHover: (category: SummaryCategory | null) => void;
}) {
    const entries = SUMMARY_ORDER.map((category) => ({ category, count: summary.counts[category] })).filter(
        (entry) => entry.count > 0,
    );

    let offset = 0;

    return (
        <div className="flex flex-col items-center gap-2">
            <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-muted">
                <span
                    aria-hidden
                    className={`size-2.5 rounded-full ring-1 ${
                        side === 'white' ? 'bg-white ring-ink/30' : 'bg-[#1E1B4B] ring-ink/40'
                    }`}
                />
                {side === 'white' ? 'White' : 'Black'}
            </span>

            <div className="relative">
                <svg viewBox="0 0 100 100" className="size-28 sm:size-32" aria-hidden focusable="false">
                    <circle cx="50" cy="50" r={RADIUS} fill="none" stroke="var(--kn-line)" strokeWidth="10" />
                    {entries.map(({ category, count }) => {
                        const length = (count / summary.total) * CIRCUMFERENCE;
                        const dashOffset = -offset;
                        offset += length;
                        const emphasized = highlight === category;
                        const dimmed = highlight !== null && !emphasized;

                        return (
                            <circle
                                key={category}
                                cx="50"
                                cy="50"
                                r={RADIUS}
                                fill="none"
                                stroke={SUMMARY_CATEGORIES[category].color}
                                strokeWidth={emphasized ? 12 : 10}
                                strokeLinecap="round"
                                strokeDasharray={`${length} ${CIRCUMFERENCE - length}`}
                                strokeDashoffset={dashOffset}
                                transform="rotate(-90 50 50)"
                                opacity={dimmed ? 0.3 : 1}
                                className="cursor-pointer transition-all duration-200"
                                onMouseEnter={() => onHover(category)}
                                onMouseLeave={() => onHover(null)}
                            />
                        );
                    })}
                </svg>
                <div className="pointer-events-none absolute inset-0 grid place-items-center text-center">
                    <div>
                        <div className="font-mono text-xl font-semibold tabular-nums text-ink">{summary.total}</div>
                        <div className="text-[9px] font-semibold tracking-wide text-muted uppercase">moves</div>
                    </div>
                </div>
            </div>
        </div>
    );
}

export default function DualDonutSummary({ positions, highlight, onHover, onSelect }: DualDonutSummaryProps) {
    const summary = categoryCounts(positions);

    return (
        <section className="rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5" aria-label="Move rating summary">
            <div className="mb-4 flex items-center justify-between gap-3">
                <h2 className="text-sm font-bold tracking-wide text-ink uppercase">Move rating</h2>
                <span className="rounded-full bg-tint px-2.5 py-1 text-[10px] font-semibold text-muted">
                    hover to filter · click to jump
                </span>
            </div>

            <div className="grid grid-cols-2 gap-3">
                {(['white', 'black'] as const).map((side) => (
                    <Donut key={side} side={side} summary={summary[side]} highlight={highlight} onHover={onHover} />
                ))}
            </div>

            <div className="mt-4 grid grid-cols-2 gap-x-3 gap-y-1">
                {(['white', 'black'] as const).map((side) => (
                    <ul key={side} className="space-y-0.5">
                        {SUMMARY_ORDER.map((category) => {
                            const meta = SUMMARY_CATEGORIES[category];
                            const count = summary[side].counts[category];
                            const active = highlight === category;

                            return (
                                <li key={category}>
                                    <button
                                        type="button"
                                        onMouseEnter={() => onHover(category)}
                                        onMouseLeave={() => onHover(null)}
                                        onFocus={() => onHover(category)}
                                        onBlur={() => onHover(null)}
                                        onClick={() => onSelect(category)}
                                        aria-pressed={active}
                                        className={`flex w-full items-center gap-1 rounded-lg px-1 py-0.5 text-left text-[11px] transition ${
                                            active ? 'bg-tint' : 'hover:bg-elevated'
                                        }`}
                                    >
                                        <span
                                            aria-hidden
                                            className="grid size-4 shrink-0 place-items-center rounded-full font-mono text-[9px] font-bold"
                                            style={{ color: meta.color, backgroundColor: meta.soft }}
                                        >
                                            {meta.symbol}
                                        </span>
                                        <span className="min-w-0 flex-1 truncate text-muted">{meta.label}</span>
                                        <span className="font-mono text-[10px] tabular-nums text-ink">{count}</span>
                                        <span className="w-7 text-right font-mono text-[10px] tabular-nums text-muted">
                                            {percentage(count, summary[side].total)}%
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                ))}
            </div>
        </section>
    );
}
