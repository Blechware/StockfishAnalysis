import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Layout from '@/components/Layout';
import type { DepthSettings } from '@/types';

interface HomeProps {
    depth: DepthSettings;
    maxPgnBytes: number;
}

export default function Home({ depth, maxPgnBytes }: HomeProps) {
    const { data, setData, post, processing, errors } = useForm({
        input: '',
        depth: depth.default,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/analyses');
    }

    return (
        <Layout>
            <Head title="Analyze a chess game" />

            <section className="mx-auto max-w-3xl pt-6 sm:pt-12">
                <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                    Analyze your chess games with{' '}
                    <span className="bg-gradient-to-r from-emerald-600 to-sky-600 bg-clip-text text-transparent">Stockfish</span>
                </h1>
                <p className="mt-3 text-slate-600 dark:text-slate-300">
                    Paste a Lichess game link or a PGN. You get an evaluation graph, best moves, move
                    classifications and accuracy for both sides.
                </p>

                <form
                    onSubmit={submit}
                    className="mt-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div>
                        <label htmlFor="input" className="mb-2 block text-sm font-medium">
                            Game link or PGN
                        </label>
                        <textarea
                            id="input"
                            value={data.input}
                            onChange={(event) => setData('input', event.target.value)}
                            rows={7}
                            required
                            placeholder={'https://lichess.org/abcd1234\n\nor\n\n[Event "Casual game"]\n1. e4 e5 2. Nf3 Nc6 …'}
                            className="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-slate-700 dark:bg-slate-950"
                            aria-invalid={errors.input !== undefined}
                            aria-describedby={errors.input !== undefined ? 'input-error' : undefined}
                        />
                        {errors.input !== undefined && (
                            <p id="input-error" className="mt-2 text-sm text-red-600 dark:text-red-400">
                                {errors.input}
                            </p>
                        )}
                        <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                            Lichess links are fetched server-side. PGN up to {Math.round(maxPgnBytes / 1024)} KB.
                            Chess.com links are not supported yet – paste the PGN instead.
                        </p>
                    </div>

                    <div>
                        <div className="mb-2 flex items-center justify-between">
                            <label htmlFor="depth" className="text-sm font-medium">
                                Analysis depth
                            </label>
                            <span className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-sm font-semibold dark:bg-slate-800">
                                {data.depth}
                            </span>
                        </div>
                        <input
                            id="depth"
                            type="range"
                            min={depth.min}
                            max={depth.max}
                            step={1}
                            value={data.depth}
                            onChange={(event) => setData('depth', Number(event.target.value))}
                            className="w-full accent-emerald-600"
                        />
                        <div className="mt-1 flex justify-between text-xs text-slate-500 dark:text-slate-400">
                            <span>{depth.min} – fast</span>
                            <span>{depth.max} – most accurate, slowest</span>
                        </div>
                        <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                            Deeper searches are more accurate but take noticeably longer per move.
                        </p>
                        {errors.depth !== undefined && (
                            <p className="mt-2 text-sm text-red-600 dark:text-red-400">{errors.depth}</p>
                        )}
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-lg bg-slate-900 px-4 py-2.5 font-medium text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                    >
                        {processing ? 'Starting analysis…' : 'Analyze game'}
                    </button>
                </form>

                <ul className="mt-8 grid gap-3 text-sm text-slate-600 sm:grid-cols-3 dark:text-slate-300">
                    {[
                        ['♟', 'Evaluation for every position'],
                        ['★', 'Best move suggestions'],
                        ['?!', 'Inaccuracies, mistakes and blunders'],
                    ].map(([icon, text]) => (
                        <li key={text} className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                            <span aria-hidden className="text-base">{icon}</span>
                            {text}
                        </li>
                    ))}
                </ul>
            </section>
        </Layout>
    );
}
