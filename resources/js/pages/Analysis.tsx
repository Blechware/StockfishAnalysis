import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    FlipVertical2,
    RotateCcw,
    TriangleAlert,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import Board from '@/components/Board';
import DualDonutSummary from '@/components/DualDonutSummary';
import EvalBar from '@/components/EvalBar';
import EvalGraph from '@/components/EvalGraph';
import Layout from '@/components/Layout';
import MoveList from '@/components/MoveList';
import ProgressBar from '@/components/ProgressBar';
import ThemeToggle from '@/components/ThemeToggle';
import TurningPoints from '@/components/TurningPoints';
import { useAnalysis } from '@/hooks/useAnalysis';
import { formatEvaluation, moveNumber, winChancePercent } from '@/lib/chess';
import {
    analyzedPlies,
    firstPlyForCategory,
    type SummaryCategory,
} from '@/lib/classification';
import type { Analysis as AnalysisData } from '@/types';

const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

interface AnalysisPageProps {
    analysis: AnalysisData;
}

type MobileTab = 'moves' | 'graph' | 'summary';

function AccuracyBadge({ side, value }: { side: 'White' | 'Black'; value: number | null }) {
    return (
        <div className="flex items-center gap-2 rounded-xl border border-line bg-elevated px-3 py-2">
            <span
                aria-hidden
                className={`size-2.5 rounded-full ring-1 ${
                    side === 'White' ? 'bg-white ring-ink/30' : 'bg-[#1E1B4B] ring-ink/40'
                }`}
            />
            <div>
                <div className="text-[10px] font-semibold tracking-wide text-muted uppercase">{side} accuracy</div>
                <div className="font-mono text-base font-semibold tabular-nums text-ink">
                    {value !== null ? `${value.toFixed(1)}%` : '–'}
                </div>
            </div>
        </div>
    );
}

export default function Analysis({ analysis: initial }: AnalysisPageProps) {
    const { data, error, refetch, isFetching } = useAnalysis(initial.id, initial);
    const analysis = data ?? initial;
    const positions = analysis.positions;
    const maxPly = Math.max(0, positions.length - 1);

    const [currentPly, setCurrentPly] = useState(0);
    const [orientation, setOrientation] = useState<'white' | 'black'>('white');
    const [showBestMove, setShowBestMove] = useState(true);
    const [highlight, setHighlight] = useState<SummaryCategory | null>(null);
    const [mobileTab, setMobileTab] = useState<MobileTab>('moves');

    useEffect(() => {
        setCurrentPly((ply) => Math.min(ply, maxPly));
    }, [maxPly]);

    const go = useCallback(
        (ply: number) => setCurrentPly(Math.max(0, Math.min(ply, maxPly))),
        [maxPly],
    );

    useEffect(() => {
        function onKey(event: KeyboardEvent) {
            const target = event.target as HTMLElement | null;
            if (target !== null && target.closest('input, textarea, select, [contenteditable="true"]') !== null) {
                return;
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                go(currentPly - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                go(currentPly + 1);
            } else if (event.key === 'Home') {
                event.preventDefault();
                go(0);
            } else if (event.key === 'End') {
                event.preventDefault();
                go(maxPly);
            }
        }

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [currentPly, go, maxPly]);

    useEffect(() => {
        document
            .querySelectorAll<HTMLElement>('[data-move-list] [data-current="true"]')
            .forEach((element) => element.scrollIntoView({ block: 'nearest' }));
    }, [currentPly]);

    const current = positions[currentPly];
    const fen = current?.fen ?? START_FEN;
    const whitePercent = winChancePercent(current?.win_chance ?? null);
    const evalLabel = formatEvaluation(current?.eval_cp ?? null, current?.eval_mate ?? null);
    const mate = current?.eval_mate ?? null;

    const game = analysis.game;
    const opening = game.opening;
    const active = analysis.status === 'queued' || analysis.status === 'running';
    const totalPlies = positions.filter((position) => position.ply > 0).length;
    const donePlies = analyzedPlies(positions);

    const moveLabel =
        currentPly === 0
            ? 'Start position'
            : `${moveNumber(currentPly)}${currentPly % 2 === 1 ? '.' : '…'} ${current?.move_san ?? ''}`;

    function selectCategory(category: SummaryCategory) {
        setHighlight(category);
        const ply = firstPlyForCategory(positions, category);

        if (ply !== null) {
            go(ply);
            setMobileTab('moves');
        }
    }

    const navButtons = [
        { label: 'First move', icon: ChevronsLeft, ply: 0 },
        { label: 'Previous move', icon: ChevronLeft, ply: currentPly - 1 },
        { label: 'Next move', icon: ChevronRight, ply: currentPly + 1 },
        { label: 'Last move', icon: ChevronsRight, ply: maxPly },
    ];

    return (
        <Layout>
            <Head title="Game analysis" />

            <section className="mb-5 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            {opening.eco !== null && opening.name !== null ? (
                                <span className="rounded-full bg-primary/12 px-2.5 py-1 text-[11px] font-semibold text-primary">
                                    <span className="font-mono">{opening.eco}</span> · {opening.name}
                                </span>
                            ) : (
                                <span className="rounded-full bg-tint px-2.5 py-1 text-[11px] font-semibold text-muted">
                                    Opening not detected yet
                                </span>
                            )}
                            {active && (
                                <span className="flex items-center gap-1.5 rounded-full bg-primary/12 px-2.5 py-1 text-[11px] font-semibold text-primary">
                                    <span className="size-1.5 animate-pulse rounded-full bg-primary" aria-hidden />
                                    Live
                                </span>
                            )}
                        </div>

                        <h1 className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-lg font-extrabold text-ink sm:text-xl">
                            <span className="truncate">{game.white ?? 'White'}</span>
                            <span className="text-sm font-semibold text-muted">vs</span>
                            <span className="truncate">{game.black ?? 'Black'}</span>
                            {game.result !== null && (
                                <span className="rounded-full bg-tint px-2 py-0.5 font-mono text-xs font-semibold text-ink">
                                    {game.result}
                                </span>
                            )}
                        </h1>

                        <p className="mt-1 text-xs text-muted">
                            Depth {analysis.depth} · {analysis.engine.name}{' '}
                            {analysis.engine.version !== 'unknown' ? analysis.engine.version : ''}
                            {opening.ply !== null && <> · left theory at ply {opening.ply}</>}
                        </p>
                    </div>

                    <ThemeToggle withLabel />
                </div>

                <div className="mt-3 grid grid-cols-2 gap-2 sm:max-w-md">
                    <AccuracyBadge side="White" value={analysis.accuracy.white} />
                    <AccuracyBadge side="Black" value={analysis.accuracy.black} />
                </div>

                {(active || analysis.status === 'failed') && (
                    <div className="mt-3">
                        <ProgressBar
                            status={analysis.status}
                            progress={analysis.progress}
                            analyzed={donePlies}
                            total={totalPlies}
                        />
                    </div>
                )}
            </section>

            {(analysis.status === 'failed' || error !== null) && (
                <section
                    role="alert"
                    className="mb-5 rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-red-700 dark:text-red-300"
                >
                    <div className="flex gap-3">
                        <TriangleAlert aria-hidden className="mt-0.5 size-5 shrink-0" />
                        <div className="min-w-0">
                            <h2 className="text-sm font-bold">Something went wrong</h2>
                            <p className="mt-0.5 text-sm break-words">
                                {error?.message ?? analysis.error ?? 'The analysis failed.'}
                            </p>
                        </div>
                    </div>
                    <div className="mt-3 flex flex-wrap gap-2 pl-8">
                        <button
                            type="button"
                            onClick={() => void refetch()}
                            disabled={isFetching}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-surface px-3 py-1.5 text-sm font-semibold text-ink transition hover:bg-elevated disabled:opacity-60"
                        >
                            <RotateCcw aria-hidden className="size-3.5" />
                            {isFetching ? 'Retrying…' : 'Try again'}
                        </button>
                        <Link
                            href="/"
                            className="inline-flex items-center gap-1.5 rounded-xl border border-red-500/30 px-3 py-1.5 text-sm font-semibold transition hover:bg-red-500/10"
                        >
                            Paste a PGN instead
                        </Link>
                    </div>
                </section>
            )}

            <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start">
                <div className="min-w-0 space-y-4">
                    <div className="rounded-2xl border border-line bg-surface p-3 shadow-sm sm:p-4">
                        <div className="mb-2 sm:hidden">
                            <EvalBar
                                whitePercent={whitePercent}
                                label={evalLabel}
                                mate={mate}
                                layout="horizontal"
                            />
                        </div>

                        <div className="flex items-stretch gap-3">
                            <div className="hidden w-8 shrink-0 sm:block">
                                <EvalBar whitePercent={whitePercent} label={evalLabel} mate={mate} />
                            </div>
                            <div className="mx-auto min-w-0 flex-1 sm:max-w-xl">
                                <Board
                                    fen={fen}
                                    orientation={orientation}
                                    bestMoveUci={current?.best_move_uci ?? null}
                                    lastMoveUci={current?.move_uci ?? null}
                                    classification={current?.classification ?? null}
                                    showBestMove={showBestMove}
                                />
                            </div>
                        </div>

                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-1.5">
                                {navButtons.map(({ label, icon: Icon, ply }) => (
                                    <button
                                        key={label}
                                        type="button"
                                        title={`${label} (${label === 'First move' || label === 'Last move' ? 'Home/End' : '←/→'})`}
                                        onClick={() => go(ply)}
                                        disabled={ply === currentPly || ply < 0 || ply > maxPly}
                                        className="grid size-9 place-items-center rounded-xl border border-line bg-surface text-ink transition hover:border-primary/40 hover:text-primary disabled:cursor-not-allowed disabled:opacity-35"
                                    >
                                        <Icon aria-hidden className="size-4" />
                                        <span className="sr-only">{label}</span>
                                    </button>
                                ))}
                                <button
                                    type="button"
                                    onClick={() => setOrientation((value) => (value === 'white' ? 'black' : 'white'))}
                                    className="ml-1 grid size-9 place-items-center rounded-xl border border-line bg-surface text-ink transition hover:border-primary/40 hover:text-primary"
                                    title="Flip board"
                                >
                                    <FlipVertical2 aria-hidden className="size-4" />
                                    <span className="sr-only">Flip board</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setShowBestMove((value) => !value)}
                                    aria-pressed={showBestMove}
                                    className={`ml-1 grid size-9 place-items-center rounded-xl border transition ${
                                        showBestMove
                                            ? 'border-primary/40 bg-primary/12 text-primary'
                                            : 'border-line bg-surface text-muted hover:text-ink'
                                    }`}
                                    title="Toggle best-move arrow"
                                >
                                    <ArrowUpRight aria-hidden className="size-4" />
                                    <span className="sr-only">Toggle best-move arrow</span>
                                </button>
                            </div>

                            <div className="font-mono text-xs text-muted tabular-nums">
                                <span className="font-semibold text-ink">{moveLabel}</span>
                                {current?.depth_reached != null && <span className="ml-2">d{current.depth_reached}</span>}
                            </div>
                        </div>
                    </div>

                    <TurningPoints
                        positions={positions}
                        onSelect={go}
                        highlight={highlight}
                    />

                    <div className="flex gap-1 rounded-full border border-line bg-tint p-1 lg:hidden" role="tablist" aria-label="Analysis sections">
                        {(
                            [
                                ['moves', 'Moves'],
                                ['graph', 'Graph'],
                                ['summary', 'Summary'],
                            ] as const
                        ).map(([value, label]) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                aria-selected={mobileTab === value}
                                onClick={() => setMobileTab(value)}
                                className={`flex-1 rounded-full px-3 py-1.5 text-sm font-semibold transition ${
                                    mobileTab === value ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>

                <div
                    className={`${
                        mobileTab === 'moves' ? 'block' : 'hidden'
                    } min-h-0 lg:sticky lg:top-20 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:block lg:h-[calc(100vh-6.5rem)]`}
                >
                    <MoveList
                        positions={positions}
                        currentPly={currentPly}
                        onSelect={go}
                        highlight={highlight}
                        className="h-[28rem] lg:h-full"
                    />
                </div>

                <div className="min-w-0 space-y-4 lg:col-start-1">
                    <div className={`${mobileTab === 'graph' ? 'block' : 'hidden'} lg:block`}>
                        <section className="rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5">
                            <div className="mb-2 flex items-center justify-between gap-3">
                                <h2 className="text-sm font-bold tracking-wide text-ink uppercase">Game momentum</h2>
                                <span className="text-[10px] font-semibold text-muted">click to jump</span>
                            </div>
                            <EvalGraph
                                positions={positions}
                                currentPly={currentPly}
                                onSelect={go}
                                highlight={highlight}
                            />
                        </section>
                    </div>

                    <div className={`${mobileTab === 'summary' ? 'block' : 'hidden'} lg:block`}>
                        <DualDonutSummary
                            positions={positions}
                            highlight={highlight}
                            onHover={setHighlight}
                            onSelect={selectCategory}
                        />
                    </div>
                </div>
            </div>
        </Layout>
    );
}
