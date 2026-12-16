import type { AnalysisStatus } from '@/types';

interface ProgressBarProps {
    status: AnalysisStatus;
    progress: number;
}

const labels: Record<AnalysisStatus, string> = {
    queued: 'Queued – waiting for a worker…',
    running: 'Analyzing…',
    completed: 'Analysis complete',
    failed: 'Analysis failed',
};

export default function ProgressBar({ status, progress }: ProgressBarProps) {
    const active = status === 'queued' || status === 'running';

    return (
        <div className="rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <div className="mb-2 flex items-center justify-between text-sm">
                <span className="flex items-center gap-2 font-medium">
                    {active && (
                        <span className="size-2 animate-pulse rounded-full bg-emerald-500" aria-hidden />
                    )}
                    {labels[status]}
                </span>
                <span className="font-mono text-xs tabular-nums text-slate-500 dark:text-slate-400">{progress}%</span>
            </div>
            <div
                className="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                role="progressbar"
                aria-valuenow={progress}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-label="Analysis progress"
            >
                <div
                    className={`h-full rounded-full transition-[width] duration-500 ${
                        status === 'failed' ? 'bg-red-500' : 'bg-emerald-500'
                    }`}
                    style={{ width: `${Math.min(100, Math.max(0, progress))}%` }}
                />
            </div>
        </div>
    );
}
