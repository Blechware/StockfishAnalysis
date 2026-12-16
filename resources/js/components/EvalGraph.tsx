import { Area, AreaChart, CartesianGrid, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import type { AnalysisPosition } from '@/types';
import { winChancePercent } from '@/lib/chess';

interface EvalGraphProps {
    positions: AnalysisPosition[];
    currentPly: number;
    onSelect: (ply: number) => void;
}

export default function EvalGraph({ positions, currentPly, onSelect }: EvalGraphProps) {
    const data = positions
        .filter((position) => position.win_chance !== null)
        .map((position) => ({
            ply: position.ply,
            white: winChancePercent(position.win_chance),
        }));

    if (data.length < 2) {
        return (
            <div className="grid h-32 place-items-center rounded-xl border border-dashed border-slate-300 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Evaluation graph appears as the analysis progresses…
            </div>
        );
    }

    return (
        <div className="h-32 w-full sm:h-40">
            <ResponsiveContainer width="100%" height="100%">
                <AreaChart
                    data={data}
                    margin={{ top: 4, right: 4, bottom: 0, left: 4 }}
                    onClick={(state) => {
                        const label = (state as { activeLabel?: string | number } | undefined)?.activeLabel;
                        if (label !== undefined) {
                            onSelect(Number(label));
                        }
                    }}
                >
                    <defs>
                        <linearGradient id="evalFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="#10b981" stopOpacity={0.75} />
                            <stop offset="100%" stopColor="#10b981" stopOpacity={0.15} />
                        </linearGradient>
                    </defs>
                    <CartesianGrid strokeDasharray="3 3" stroke="currentColor" className="text-slate-200 dark:text-slate-800" vertical={false} />
                    <XAxis dataKey="ply" hide />
                    <YAxis domain={[0, 100]} hide />
                    <ReferenceLine y={50} stroke="currentColor" className="text-slate-400 dark:text-slate-600" strokeDasharray="4 4" />
                    <ReferenceLine x={currentPly} stroke="#6366f1" strokeWidth={2} />
                    <Tooltip
                        formatter={(value) => [`${Number(value).toFixed(0)}%`, 'White wins']}
                        labelFormatter={(label) => `Ply ${label}`}
                        contentStyle={{ fontSize: 12, borderRadius: 8 }}
                    />
                    <Area
                        type="monotone"
                        dataKey="white"
                        stroke="#059669"
                        strokeWidth={2}
                        fill="url(#evalFill)"
                        isAnimationActive={false}
                        connectNulls
                    />
                </AreaChart>
            </ResponsiveContainer>
        </div>
    );
}
