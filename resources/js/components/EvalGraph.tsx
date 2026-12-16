import {
    Area,
    AreaChart,
    CartesianGrid,
    ReferenceDot,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import type { AnalysisPosition } from '@/types';
import { winChancePercent } from '@/lib/chess';
import { SUMMARY_CATEGORIES, SUMMARY_ORDER, summaryCategory, type SummaryCategory } from '@/lib/classification';

interface EvalGraphProps {
    positions: AnalysisPosition[];
    currentPly: number;
    onSelect: (ply: number) => void;
    highlight?: SummaryCategory | null;
}

export default function EvalGraph({ positions, currentPly, onSelect, highlight = null }: EvalGraphProps) {
    const data = positions
        .filter((position) => position.win_chance !== null)
        .map((position) => ({
            ply: position.ply,
            white: winChancePercent(position.win_chance),
            san: position.move_san,
            classification: position.classification,
        }));

    if (data.length < 2) {
        return (
            <div className="grid h-32 place-items-center rounded-xl border border-dashed border-line text-sm text-muted">
                Evaluation graph appears as the analysis progresses…
            </div>
        );
    }

    return (
        <div>
            <div
                className="h-36 w-full sm:h-44"
                role="img"
                aria-label="Evaluation graph over the whole game, from White's perspective"
            >
                <ResponsiveContainer width="100%" height="100%">
                <AreaChart
                    data={data}
                    margin={{ top: 8, right: 8, bottom: 0, left: 8 }}
                    onClick={(state) => {
                        const label = (state as { activeLabel?: string | number } | undefined)?.activeLabel;
                        if (label !== undefined) {
                            onSelect(Number(label));
                        }
                    }}
                >
                    <defs>
                        <linearGradient id="momentumFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="var(--kn-primary)" stopOpacity={0.55} />
                            <stop offset="100%" stopColor="var(--kn-primary)" stopOpacity={0.08} />
                        </linearGradient>
                    </defs>
                    <CartesianGrid
                        strokeDasharray="3 3"
                        stroke="currentColor"
                        className="text-line"
                        vertical={false}
                    />
                    <XAxis dataKey="ply" hide />
                    <YAxis domain={[0, 100]} hide />
                    <ReferenceLine y={50} stroke="currentColor" className="text-muted/50" strokeDasharray="4 4" />
                    <ReferenceLine x={currentPly} stroke="var(--kn-ink)" strokeOpacity={0.35} strokeWidth={1.5} />
                    <Tooltip
                        formatter={(value) => [`${Number(value).toFixed(0)}%`, 'White wins']}
                        labelFormatter={(label) => {
                            const point = data.find((entry) => entry.ply === Number(label));

                            return point?.san != null ? `Ply ${label} · ${point.san}` : `Ply ${label}`;
                        }}
                        contentStyle={{
                            fontSize: 12,
                            borderRadius: 12,
                            background: 'var(--kn-surface)',
                            border: '1px solid var(--kn-line)',
                            color: 'var(--kn-ink)',
                        }}
                    />
                    <Area
                        type="monotone"
                        dataKey="white"
                        stroke="var(--kn-primary)"
                        strokeWidth={2}
                        fill="url(#momentumFill)"
                        baseValue={50}
                        isAnimationActive={false}
                        connectNulls
                    />
                    {data.map((point) => {
                        if (point.classification === null) {
                            return null;
                        }

                        const category = summaryCategory(point.classification);
                        const meta = SUMMARY_CATEGORIES[category];
                        const emphasized = highlight === category;
                        const dimmed = highlight !== null && !emphasized;
                        const severe = category === 'inaccuracy' || category === 'mistake' || category === 'blunder';
                        const notable = severe || category === 'brilliant' || category === 'great';

                        return (
                            <ReferenceDot
                                key={point.ply}
                                x={point.ply}
                                y={point.white}
                                r={emphasized ? 5 : notable ? 3 : 2}
                                fill={meta.color}
                                stroke={emphasized ? 'var(--kn-surface)' : 'none'}
                                strokeWidth={emphasized ? 2 : 0}
                                opacity={dimmed ? 0.2 : 1}
                                ifOverflow="extendDomain"
                            />
                        );
                    })}
                </AreaChart>
                </ResponsiveContainer>
            </div>

            <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                {SUMMARY_ORDER.map((category) => {
                    const meta = SUMMARY_CATEGORIES[category];

                    return (
                        <span key={category} className="inline-flex items-center gap-1 text-[10px] font-medium text-muted">
                            <span
                                aria-hidden
                                className="size-1.5 rounded-full"
                                style={{ backgroundColor: meta.color }}
                            />
                            {meta.symbol} {meta.label}
                        </span>
                    );
                })}
            </div>
        </div>
    );
}
