import { Head, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import Layout from '@/components/Layout';
import { useChessComGames } from '@/hooks/useChessComGames';
import type { ChessComGame, DepthSettings } from '@/types';

interface HomeProps {
    depth: DepthSettings;
    maxPgnBytes: number;
}

type Tab = 'link' | 'chesscom';

const timeClassLabel: Record<string, string> = {
    bullet: 'Bullet',
    blitz: 'Blitz',
    rapid: 'Rapid',
    daily: 'Daily',
};

export default function Home({ depth, maxPgnBytes }: HomeProps) {
    const [tab, setTab] = useState<Tab>('link');
    const [chessComUser, setChessComUser] = useState('');
    const [lookupUser, setLookupUser] = useState<string | null>(null);

    const linkForm = useForm({ input: '', depth: depth.default });
    const chessComForm = useForm({ input: '', depth: depth.default });
    const gamesQuery = useChessComGames(lookupUser);

    function switchTab(next: Tab) {
        setTab(next);
        linkForm.clearErrors();
        chessComForm.clearErrors();
    }

    function submitLink(event: FormEvent) {
        event.preventDefault();
        linkForm.post('/analyses');
    }

    function loadGames(event: FormEvent) {
        event.preventDefault();
        chessComForm.clearErrors();

        if (chessComUser.trim() !== '') {
            setLookupUser(chessComUser.trim());
        }
    }

    function analyzeGame(game: ChessComGame) {
        chessComForm.setData('input', game.import_input);
        chessComForm.post('/analyses', { preserveScroll: true });
    }

    function changeDepth(value: number) {
        linkForm.setData('depth', value);
        chessComForm.setData('depth', value);
    }

    const games = gamesQuery.data?.games ?? [];
    const profile = gamesQuery.data?.profile;

    return (
        <Layout>
            <Head title="Analyze a chess game" />

            <section className="mx-auto max-w-3xl pt-6 sm:pt-12">
                <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                    Analyze your chess games with{' '}
                    <span className="bg-gradient-to-r from-emerald-600 to-sky-600 bg-clip-text text-transparent">Stockfish</span>
                </h1>
                <p className="mt-3 text-slate-600 dark:text-slate-300">
                    Paste a Lichess game link, a PGN or pick a game from your Chess.com account. You get an
                    evaluation graph, best moves, move classifications and accuracy for both sides.
                </p>

                <div className="mt-8">
                    <div
                        className="mb-3 flex gap-1 rounded-xl bg-slate-200/70 p-1 dark:bg-slate-800"
                        role="tablist"
                        aria-label="Game source"
                    >
                        {(
                            [
                                ['link', 'Link or PGN'],
                                ['chesscom', 'Chess.com'],
                            ] as const
                        ).map(([value, label]) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                aria-selected={tab === value}
                                onClick={() => switchTab(value)}
                                className={`flex-1 rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                    tab === value
                                        ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    <form
                        onSubmit={tab === 'link' ? submitLink : loadGames}
                        className="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                    >
                        {tab === 'link' ? (
                            <div>
                                <label htmlFor="input" className="mb-2 block text-sm font-medium">
                                    Game link or PGN
                                </label>
                                <textarea
                                    id="input"
                                    value={linkForm.data.input}
                                    onChange={(event) => linkForm.setData('input', event.target.value)}
                                    rows={7}
                                    required
                                    placeholder={'https://lichess.org/abcd1234\n\nor\n\n[Event "Casual game"]\n1. e4 e5 2. Nf3 Nc6 …'}
                                    className="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-slate-700 dark:bg-slate-950"
                                    aria-invalid={linkForm.errors.input !== undefined}
                                />
                                {linkForm.errors.input !== undefined && (
                                    <p className="mt-2 text-sm text-red-600 dark:text-red-400">{linkForm.errors.input}</p>
                                )}
                                <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    Lichess links are fetched server-side. PGN up to {Math.round(maxPgnBytes / 1024)} KB.
                                    For Chess.com use the Chess.com tab.
                                </p>
                            </div>
                        ) : (
                            <div>
                                <label htmlFor="chesscom-user" className="mb-2 block text-sm font-medium">
                                    Chess.com username or profile link
                                </label>
                                <div className="flex flex-col gap-2 sm:flex-row">
                                    <input
                                        id="chesscom-user"
                                        type="text"
                                        value={chessComUser}
                                        onChange={(event) => setChessComUser(event.target.value)}
                                        required
                                        placeholder="Hikaru or https://www.chess.com/member/Hikaru"
                                        className="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 dark:border-slate-700 dark:bg-slate-950"
                                    />
                                    <button
                                        type="submit"
                                        disabled={gamesQuery.isFetching}
                                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium transition hover:bg-slate-100 disabled:opacity-60 dark:border-slate-700 dark:hover:bg-slate-800"
                                    >
                                        {gamesQuery.isFetching ? 'Loading…' : 'Load games'}
                                    </button>
                                </div>
                                <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    Official Chess.com API, no login needed: public games of the last month are listed.
                                </p>
                            </div>
                        )}

                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <label htmlFor="depth" className="text-sm font-medium">
                                    Analysis depth
                                </label>
                                <span className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-sm font-semibold dark:bg-slate-800">
                                    {linkForm.data.depth}
                                </span>
                            </div>
                            <input
                                id="depth"
                                type="range"
                                min={depth.min}
                                max={depth.max}
                                step={1}
                                value={linkForm.data.depth}
                                onChange={(event) => changeDepth(Number(event.target.value))}
                                className="w-full accent-emerald-600"
                            />
                            <div className="mt-1 flex justify-between text-xs text-slate-500 dark:text-slate-400">
                                <span>{depth.min} – fast</span>
                                <span>{depth.max} – most accurate, slowest</span>
                            </div>
                        </div>

                        {tab === 'link' && (
                            <button
                                type="submit"
                                disabled={linkForm.processing}
                                className="w-full rounded-lg bg-slate-900 px-4 py-2.5 font-medium text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                            >
                                {linkForm.processing ? 'Starting analysis…' : 'Analyze game'}
                            </button>
                        )}
                    </form>
                </div>

                {tab === 'chesscom' && lookupUser !== null && (
                    <section className="mt-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        {gamesQuery.isPending && (
                            <p className="text-sm text-slate-500 dark:text-slate-400">Loading games of {lookupUser}…</p>
                        )}

                        {gamesQuery.isError && (
                            <p className="text-sm text-red-600 dark:text-red-400">{(gamesQuery.error as Error).message}</p>
                        )}

                        {gamesQuery.isSuccess && (
                            <>
                                {profile !== undefined && (
                                    <div className="mb-3 flex items-center gap-3">
                                        {profile.avatar !== null && (
                                            <img
                                                src={profile.avatar}
                                                alt=""
                                                className="size-10 rounded-full ring-1 ring-slate-200 dark:ring-slate-700"
                                            />
                                        )}
                                        <div>
                                            <div className="font-semibold">{profile.username}</div>
                                            {profile.name !== null && (
                                                <div className="text-xs text-slate-500 dark:text-slate-400">{profile.name}</div>
                                            )}
                                        </div>
                                        <span className="ml-auto text-xs text-slate-500 dark:text-slate-400">
                                            Last month · standard chess
                                        </span>
                                    </div>
                                )}

                                {chessComForm.errors.input !== undefined && (
                                    <p className="mb-3 text-sm text-red-600 dark:text-red-400">
                                        {chessComForm.errors.input}
                                    </p>
                                )}

                                {games.length === 0 ? (
                                    <p className="py-4 text-sm text-slate-500 dark:text-slate-400">
                                        No finished standard games found in the last month.
                                    </p>
                                ) : (
                                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {games.map((game) => (
                                            <li key={game.id} className="flex items-center justify-between gap-3 py-2.5">
                                                <div className="min-w-0">
                                                    <div className="truncate text-sm font-medium">
                                                        {game.white ?? '?'} ({game.white_rating ?? '–'})
                                                        <span className="mx-1.5 text-slate-400">vs</span>
                                                        {game.black ?? '?'} ({game.black_rating ?? '–'})
                                                    </div>
                                                    <div className="text-xs text-slate-500 dark:text-slate-400">
                                                        {game.result ?? '–'} ·{' '}
                                                        {game.time_class !== null ? (timeClassLabel[game.time_class] ?? game.time_class) : '–'} ·{' '}
                                                        {new Date(game.end_time * 1000).toLocaleDateString()}
                                                    </div>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => analyzeGame(game)}
                                                    disabled={chessComForm.processing}
                                                    className="shrink-0 rounded-lg bg-slate-900 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                                                >
                                                    {chessComForm.processing ? '…' : 'Analyze'}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </>
                        )}
                    </section>
                )}

                <ul className="mt-8 grid gap-3 text-sm text-slate-600 sm:grid-cols-3 dark:text-slate-300">
                    {[
                        ['♟', 'Evaluation for every position'],
                        ['★', 'Best move suggestions'],
                        ['?!', 'Inaccuracies, mistakes and blunders'],
                    ].map(([icon, text]) => (
                        <li
                            key={text}
                            className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <span aria-hidden className="text-base">
                                {icon}
                            </span>
                            {text}
                        </li>
                    ))}
                </ul>
            </section>
        </Layout>
    );
}
