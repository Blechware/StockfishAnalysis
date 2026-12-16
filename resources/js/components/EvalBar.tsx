interface EvalBarProps {
    whitePercent: number;
    label: string;
}

export default function EvalBar({ whitePercent, label }: EvalBarProps) {
    const clamped = Math.min(100, Math.max(0, whitePercent));

    return (
        <div className="flex h-full flex-col items-center gap-2" aria-hidden>
            <div className="relative w-6 flex-1 overflow-hidden rounded-md bg-slate-800 ring-1 ring-slate-300 dark:bg-slate-200 dark:ring-slate-700">
                <div
                    className="absolute inset-x-0 bottom-0 bg-slate-100 transition-[height] duration-300 dark:bg-slate-900"
                    style={{ height: `${clamped}%` }}
                />
                <div className="absolute inset-x-0 top-1/2 h-px bg-slate-400/60" />
            </div>
            <span className="w-14 text-center font-mono text-xs font-medium tabular-nums text-slate-600 dark:text-slate-300">
                {label}
            </span>
        </div>
    );
}
