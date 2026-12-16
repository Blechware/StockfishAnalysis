import type { AnalysisStatus } from '@/types';

interface ProgressBarProps {
    status: AnalysisStatus;
    progress: number;
    /** Already analyzed plies and the total number of plies in the game. */
    analyzed?: number;
    total?: number;
}

const labels: Record<AnalysisStatus, string> = {
    queued: 'Queued – waiting for a worker…',
    running: 'Analyzing…',
    completed: 'Analysis complete',
    failed: 'Analysis failed',
};

export default function ProgressBar({ status, progress, analyzed, total }: ProgressBarProps) {
    const active = status === 'queued' || status === 'running';
    const clamped = Math.min(100, Math.max(0, progress));

    const detail =
        status === 'running' && analyzed !== undefined && total !== undefined && total > 0
            ? `Analyzing move ${Math.min(analyzed, total)} of ${total}…`
            : labels[status];

    return (
        <div
            className={`rounded-2xl border px-4 py-3 ${
                status === 'failed'
                    ? 'border-red-500/30 bg-red-500/10'
                    : 'border-line bg-tint'
            }`}
            aria-live="polite"
        >
            <div className="mb-2 flex items-center justify-between gap-3 text-sm">
                <span className="flex min-w-0 items-center gap-2 font-medium text-ink">
                    {active && (
                        <span className="relative flex size-2 shrink-0" aria-hidden>
                            <span className="absolute inline-flex size-full animate-ping rounded-full bg-primary opacity-60" />
                            <span className="relative inline-flex size-2 rounded-full bg-primary" />
                        </span>
                    )}
                    <span className="truncate">{detail}</span>
                </span>
                <span className="shrink-0 font-mono text-xs font-semibold tabular-nums text-muted">{clamped}%</span>
            </div>
            <div
                className="h-1.5 overflow-hidden rounded-full bg-line"
                role="progressbar"
                aria-valuenow={clamped}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-label="Analysis progress"
            >
                <div
                    className={`h-full rounded-full transition-[width] duration-500 ${
                        status === 'failed' ? 'bg-red-500' : 'bg-primary'
                    }`}
                    style={{ width: `${clamped}%` }}
                />
            </div>
        </div>
    );
}
