import { Head } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import Board from '@/components/Board';
import EvalBar from '@/components/EvalBar';
import EvalGraph from '@/components/EvalGraph';
import Layout from '@/components/Layout';
import MoveList from '@/components/MoveList';
import ProgressBar from '@/components/ProgressBar';
import { useAnalysis } from '@/hooks/useAnalysis';
import { formatEvaluation, moveNumber, winChancePercent } from '@/lib/chess';
import type { Analysis as AnalysisData } from '@/types';

const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

interface AnalysisPageProps {
    analysis: AnalysisData;
}

export default function Analysis({ analysis: initial }: AnalysisPageProps) {
    const { data, error } = useAnalysis(initial.id, initial);
    const analysis = data ?? initial;
    const positions = analysis.positions;
    const maxPly = Math.max(0, positions.length - 1);

    const [currentPly, setCurrentPly] = useState(0);
    const [orientation, setOrientation] = useState<'white' | 'black'>('white');

    useEffect(() => {
        setCurrentPly((ply) => Math.min(ply, maxPly));
    }, [maxPly]);

    const go = useCallback(
        (ply: number) => setCurrentPly(Math.max(0, Math.min(ply, maxPly))),
        [maxPly],
    );

    useEffect(() => {
        function onKey(event: KeyboardEvent) {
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
            .querySelector('[data-move-list] [data-current="true"]')
            ?.scrollIntoView({ block: 'nearest' });
    }, [currentPly]);

    const current = positions[currentPly];
    const fen = current?.fen ?? START_FEN;
    const whitePercent = winChancePercent(current?.win_chance ?? null);
    const evalLabel = formatEvaluation(current?.eval_cp ?? null, current?.eval_mate ?? null);

    const game = analysis.game;
    const opening = game.opening;
    const active = analysis.status === 'queued' || analysis.status === 'running';

    const classificationCounts = useMemo(() => {
        const counts: Record<string, number> = {};

        for (const position of positions) {
            if (position.classification !== null) {
                counts[position.classification] = (counts[position.classification] ?? 0) + 1;
            }
        }

        return counts;
    }, [positions]);

    return (
        <Layout>
            <Head title="Game analysis" />

            <section className="mb-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900">
                <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                    <div className="min-w-0">
                        <h1 className="truncate text-lg font-bold sm:text-xl">
                            {game.white ?? 'White'} <span className="text-slate-400">vs</span> {game.black ?? 'Black'}
                            {game.result !== null && (
                                <span className="ml-2 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-sm dark:bg-slate-800">
                                    {game.result}
                                </span>
                            )}
                        </h1>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {opening.eco !== null && opening.name !== null ? (
                                <>
                                    <span className="font-mono font-medium">{opening.eco}</span> {opening.name}
                                    {opening.ply !== null && <> · left theory at ply {opening.ply}</>}
                                </>
                            ) : (
                                'Opening not detected yet'
                            )}
                        </p>
                    </div>

                    <div className="flex items-center gap-4 text-sm">
                        <div className="text-right">
                            <div className="text-xs uppercase tracking-wide text-slate-400">White accuracy</div>
                            <div className="font-mono text-lg font-semibold text-emerald-600 dark:text-emerald-400">
                                {analysis.accuracy.white !== null ? `${analysis.accuracy.white.toFixed(1)}%` : '–'}
                            </div>
                        </div>
                        <div className="text-right">
                            <div className="text-xs uppercase tracking-wide text-slate-400">Black accuracy</div>
                            <div className="font-mono text-lg font-semibold text-sky-600 dark:text-sky-400">
                                {analysis.accuracy.black !== null ? `${analysis.accuracy.black.toFixed(1)}%` : '–'}
                            </div>
                        </div>
                        <div className="hidden text-right text-xs text-slate-500 sm:block dark:text-slate-400">
                            <div>Depth {analysis.depth}</div>
                            <div>
                                {analysis.engine.name} {analysis.engine.version !== 'unknown' ? analysis.engine.version : ''}
                            </div>
                        </div>
                    </div>
                </div>

                {(analysis.status === 'queued' || analysis.status === 'running' || analysis.status === 'failed') && (
                    <div className="mt-4">
                        <ProgressBar status={analysis.status} progress={analysis.progress} />
                    </div>
                )}

                {analysis.status === 'failed' && (
                    <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/50 dark:text-red-300">
                        {analysis.error ?? 'The analysis failed.'}
                    </p>
                )}

                {error !== null && (
                    <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/50 dark:text-red-300">
                        {error.message}
                    </p>
                )}

                {analysis.status === 'completed' && Object.keys(classificationCounts).length > 0 && (
                    <div className="mt-3 flex flex-wrap gap-2 text-xs">
                        {Object.entries(classificationCounts).map(([classification, count]) => (
                            <span
                                key={classification}
                                className="rounded-full border border-slate-200 px-2 py-0.5 capitalize text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                {classification}: {count}
                            </span>
                        ))}
                    </div>
                )}
            </section>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div className="min-w-0 space-y-4">
                    <div className="flex items-stretch gap-3 sm:gap-4">
                        <div className="w-6 shrink-0 py-1">
                            <EvalBar whitePercent={whitePercent} label={evalLabel} />
                        </div>
                        <div className="min-w-0 flex-1">
                            <Board
                                fen={fen}
                                orientation={orientation}
                                bestMoveUci={current?.best_move_uci ?? null}
                                lastMoveUci={current?.move_uci ?? null}
                                classification={current?.classification ?? null}
                            />
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-1">
                            {[
                                ['⏮', 0, 'First move (Home)'],
                                ['◀', currentPly - 1, 'Previous move (←)'],
                                ['▶', currentPly + 1, 'Next move (→)'],
                                ['⏭', maxPly, 'Last move (End)'],
                            ].map(([label, ply, title]) => (
                                <button
                                    key={String(title)}
                                    type="button"
                                    title={String(title)}
                                    onClick={() => go(Number(ply))}
                                    disabled={Number(ply) === currentPly}
                                    className="rounded-md border border-slate-300 px-2.5 py-1 text-sm transition hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:hover:bg-slate-800"
                                >
                                    {label}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={() => setOrientation((value) => (value === 'white' ? 'black' : 'white'))}
                                className="ml-2 rounded-md border border-slate-300 px-2.5 py-1 text-sm transition hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                                title="Flip board"
                            >
                                ⇅ Flip
                            </button>
                        </div>

                        <div className="font-mono text-sm text-slate-500 dark:text-slate-400">
                            {currentPly === 0
                                ? 'Start position'
                                : `${moveNumber(currentPly)}${currentPly % 2 === 1 ? '.' : '…'} ${current?.move_san ?? ''}`}
                            {current?.depth_reached !== null && current?.depth_reached !== undefined && (
                                <span className="ml-2 text-xs">d{current.depth_reached}</span>
                            )}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-1 flex items-center justify-between px-1 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <span>Evaluation graph</span>
                            <span>click to jump</span>
                        </div>
                        <EvalGraph positions={positions} currentPly={currentPly} onSelect={go} />
                    </div>

                    {active && (
                        <p className="text-center text-xs text-slate-500 dark:text-slate-400">
                            Results update live while the engine is running…
                        </p>
                    )}
                </div>

                <div className="min-h-[420px] lg:h-[calc(100vh-22rem)] lg:min-h-[520px]">
                    <MoveList positions={positions} currentPly={currentPly} onSelect={go} />
                </div>
            </div>
        </Layout>
    );
}
