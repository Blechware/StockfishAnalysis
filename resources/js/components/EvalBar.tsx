interface EvalBarProps {
    whitePercent: number;
    label: string;
    mate?: number | null;
    layout?: 'vertical' | 'horizontal';
}

/**
 * Evaluation from White's perspective: the filled part is White's winning
 * chance. Mate scores get their own pill so "#4" is never confused with +4.
 */
export default function EvalBar({ whitePercent, label, mate = null, layout = 'vertical' }: EvalBarProps) {
    const clamped = Math.min(100, Math.max(0, whitePercent));
    const value = mate !== null ? (mate > 0 ? `#${mate}` : `-#${Math.abs(mate)}`) : label;
    const description =
        mate !== null
            ? `Mate in ${Math.abs(mate)} for ${mate > 0 ? 'White' : 'Black'}`
            : `Evaluation ${label}, White winning chance ${Math.round(clamped)} percent`;

    const meter = (
        <div
            role="meter"
            aria-label="Evaluation from White's perspective"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={Math.round(clamped)}
            aria-valuetext={description}
            className={
                layout === 'vertical'
                    ? 'relative min-h-24 w-4 flex-1 overflow-hidden rounded-full bg-[#1E1B4B] ring-1 ring-line dark:bg-elevated'
                    : 'relative h-2.5 flex-1 overflow-hidden rounded-full bg-[#1E1B4B] dark:bg-elevated'
            }
        >
            <div
                className="absolute bg-[#F8FAFC] transition-[width,height] duration-300"
                style={
                    layout === 'vertical'
                        ? { left: 0, right: 0, bottom: 0, height: `${clamped}%` }
                        : { top: 0, bottom: 0, left: 0, width: `${clamped}%` }
                }
            />
            <div
                aria-hidden
                className={
                    layout === 'vertical'
                        ? 'absolute inset-x-0 top-1/2 h-px bg-white/40'
                        : 'absolute inset-y-0 left-1/2 w-px bg-white/40'
                }
            />
        </div>
    );

    const valuePill = (
        <span
            title={description}
            className="rounded-full border border-line bg-surface px-1.5 py-0.5 text-center font-mono text-[10px] font-semibold tabular-nums text-ink"
        >
            {value}
        </span>
    );

    if (layout === 'horizontal') {
        return (
            <div className="flex items-center gap-2">
                {valuePill}
                {meter}
                {mate !== null && (
                    <span className="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary">
                        Mate in {Math.abs(mate)} · {mate > 0 ? 'White' : 'Black'}
                    </span>
                )}
            </div>
        );
    }

    return (
        <div className="flex h-full flex-col items-center gap-2">
            {meter}
            {valuePill}
        </div>
    );
}
