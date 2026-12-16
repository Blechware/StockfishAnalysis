import { Head, useForm } from '@inertiajs/react';
import { Clock3, Gauge, Sparkles, Swords, Target, TriangleAlert, TrendingUp } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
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

const fieldClass =
    'w-full rounded-xl border border-line bg-elevated px-3 py-2.5 text-sm text-ink placeholder:text-muted/70 transition focus:border-primary focus:ring-2 focus:ring-primary/25 focus:outline-none';

function FieldError({ message }: { message?: string }) {
    if (message === undefined) {
        return null;
    }

    return (
        <p
            role="alert"
            className="mt-2 flex items-start gap-1.5 rounded-xl bg-red-500/10 px-2.5 py-1.5 text-xs font-medium text-red-600 dark:text-red-400"
        >
            <TriangleAlert aria-hidden className="mt-0.5 size-3.5 shrink-0" />
            {message}
        </p>
    );
}

function Step({ number, title, hint, children }: { number: number; title: string; hint?: ReactNode; children: ReactNode }) {
    return (
        <div className="relative pl-11">
            <span
                aria-hidden
                className="absolute top-0 left-0 grid size-7 place-items-center rounded-full bg-primary/12 font-display text-sm font-extrabold text-primary"
            >
                {number}
            </span>
            <div className="mb-2 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                <h2 className="text-sm font-bold text-ink">{title}</h2>
                {hint !== undefined && <span className="text-[11px] text-muted">{hint}</span>}
            </div>
            {children}
        </div>
    );
}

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
    const depthErrors = linkForm.errors.depth ?? chessComForm.errors.depth;

    return (
        <Layout>
            <Head title="Analyze a chess game" />

            <section className="mx-auto max-w-3xl pt-2 sm:pt-6">
                <div className="mb-6 text-center sm:mb-8">
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-line bg-tint px-3 py-1 text-[11px] font-semibold text-primary">
                        <Sparkles aria-hidden className="size-3.5" />
                        Playful &amp; approachable coach
                    </span>
                    <h1 className="mt-3 text-3xl font-extrabold tracking-tight text-balance text-ink sm:text-4xl">
                        Let’s review your game together
                    </h1>
                    <p className="mx-auto mt-3 max-w-xl text-sm text-muted sm:text-base">
                        Paste a Lichess link, a PGN or pick one of your Chess.com games. You get an evaluation graph,
                        best moves, move ratings and accuracy for both sides.
                    </p>
                </div>

                <div
                    className="mb-3 flex gap-1 rounded-full border border-line bg-tint p-1"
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
                            className={`flex-1 rounded-full px-3 py-1.5 text-sm font-semibold transition ${
                                tab === value
                                    ? 'bg-surface text-ink shadow-sm'
                                    : 'text-muted hover:text-ink'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                <form
                    onSubmit={tab === 'link' ? submitLink : loadGames}
                    className="space-y-6 rounded-2xl border border-line bg-surface p-5 shadow-md sm:p-7"
                >
                    <Step
                        number={1}
                        title={tab === 'link' ? 'Paste a Lichess link or a PGN' : 'Find your Chess.com games'}
                        hint={tab === 'link' ? `PGN up to ${Math.round(maxPgnBytes / 1024)} KB` : 'no login needed'}
                    >
                        {tab === 'link' ? (
                            <div>
                                <label htmlFor="input" className="sr-only">
                                    Game link or PGN
                                </label>
                                <textarea
                                    id="input"
                                    value={linkForm.data.input}
                                    onChange={(event) => linkForm.setData('input', event.target.value)}
                                    rows={7}
                                    required
                                    placeholder={
                                        'https://lichess.org/abcd1234\n\nor paste a PGN from another platform:\n\n[Event "Casual game"]\n1. e4 e5 2. Nf3 Nc6 …'
                                    }
                                    aria-invalid={linkForm.errors.input !== undefined}
                                    className={`${fieldClass} resize-y font-mono text-xs sm:text-sm`}
                                />
                                <FieldError message={linkForm.errors.input} />
                                <p className="mt-2 text-xs text-muted">
                                    Lichess links are fetched for you. For Chess.com, other platforms or offline games,
                                    paste the PGN instead.
                                </p>
                            </div>
                        ) : (
                            <div>
                                <label htmlFor="chesscom-user" className="sr-only">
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
                                        className={`${fieldClass} min-w-0 flex-1`}
                                    />
                                    <button
                                        type="submit"
                                        disabled={gamesQuery.isFetching}
                                        className="rounded-xl border border-line bg-elevated px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-primary/40 hover:text-primary disabled:opacity-60"
                                    >
                                        {gamesQuery.isFetching ? 'Loading…' : 'Load games'}
                                    </button>
                                </div>
                                <FieldError message={chessComForm.errors.input} />
                                <p className="mt-2 text-xs text-muted">
                                    Official Chess.com API: public standard games of the last month.
                                </p>
                            </div>
                        )}
                    </Step>

                    <div className="border-t border-line" />

                    <Step number={2} title="Choose an analysis depth" hint={<span className="font-mono">{linkForm.data.depth}</span>}>
                        <label htmlFor="depth" className="sr-only">
                            Analysis depth
                        </label>
                        <div className="flex items-center gap-4">
                            <input
                                id="depth"
                                type="range"
                                min={depth.min}
                                max={depth.max}
                                step={1}
                                value={linkForm.data.depth}
                                onChange={(event) => changeDepth(Number(event.target.value))}
                                className="w-full cursor-pointer"
                                aria-describedby="depth-hint"
                            />
                            <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/12 font-mono text-base font-bold text-primary">
                                {linkForm.data.depth}
                            </span>
                        </div>
                        <div className="mt-1.5 flex justify-between text-[11px] text-muted" id="depth-hint">
                            <span className="flex items-center gap-1">
                                <Gauge aria-hidden className="size-3" /> {depth.min} – fast
                            </span>
                            <span className="flex items-center gap-1">
                                higher depth = longer wait <Clock3 aria-hidden className="size-3" /> {depth.max} – most accurate
                            </span>
                        </div>
                        <FieldError message={depthErrors} />
                    </Step>

                    <div className="border-t border-line" />

                    <Step number={3} title="Start the review">
                        {tab === 'link' ? (
                            <button
                                type="submit"
                                disabled={linkForm.processing}
                                className="w-full rounded-xl bg-primary px-4 py-3 font-display text-base font-bold text-white shadow-sm transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60 dark:text-[#111322]"
                            >
                                {linkForm.processing ? 'Starting analysis…' : 'Start analysis'}
                            </button>
                        ) : (
                            <p className="rounded-xl bg-elevated px-3 py-2.5 text-xs text-muted">
                                Load your games in step 1, then hit <span className="font-semibold text-ink">Analyze</span> on
                                one of them.
                            </p>
                        )}
                    </Step>
                </form>

                {tab === 'chesscom' && lookupUser !== null && (
                    <section className="mt-4 rounded-2xl border border-line bg-surface p-5 shadow-sm">
                        {gamesQuery.isPending && <p className="text-sm text-muted">Loading games of {lookupUser}…</p>}

                        {gamesQuery.isError && (
                            <p className="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400">
                                {(gamesQuery.error as Error).message}
                            </p>
                        )}

                        {gamesQuery.isSuccess && (
                            <>
                                {profile !== undefined && (
                                    <div className="mb-3 flex items-center gap-3">
                                        {profile.avatar !== null && (
                                            <img
                                                src={profile.avatar}
                                                alt=""
                                                className="size-10 rounded-full ring-1 ring-line"
                                            />
                                        )}
                                        <div className="min-w-0">
                                            <div className="truncate font-semibold text-ink">{profile.username}</div>
                                            {profile.name !== null && (
                                                <div className="truncate text-xs text-muted">{profile.name}</div>
                                            )}
                                        </div>
                                        <span className="ml-auto shrink-0 rounded-full bg-tint px-2.5 py-1 text-[10px] font-semibold text-muted">
                                            Last month · standard
                                        </span>
                                    </div>
                                )}

                                {games.length === 0 ? (
                                    <p className="py-4 text-sm text-muted">
                                        No finished standard games found in the last month.
                                    </p>
                                ) : (
                                    <ul className="divide-y divide-line">
                                        {games.map((game) => (
                                            <li key={game.id} className="flex items-center justify-between gap-3 py-2.5">
                                                <div className="min-w-0">
                                                    <div className="truncate text-sm font-medium text-ink">
                                                        {game.white ?? '?'} ({game.white_rating ?? '–'})
                                                        <span className="mx-1.5 text-muted">vs</span>
                                                        {game.black ?? '?'} ({game.black_rating ?? '–'})
                                                    </div>
                                                    <div className="text-xs text-muted">
                                                        {game.result ?? '–'} ·{' '}
                                                        {game.time_class !== null
                                                            ? (timeClassLabel[game.time_class] ?? game.time_class)
                                                            : '–'}{' '}
                                                        · {new Date(game.end_time * 1000).toLocaleDateString()}
                                                    </div>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => analyzeGame(game)}
                                                    disabled={chessComForm.processing}
                                                    className="shrink-0 rounded-xl bg-primary px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60 dark:text-[#111322]"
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

                <ul className="mt-8 grid gap-3 sm:grid-cols-3">
                    {[
                        { icon: TrendingUp, title: 'Every position', text: 'Evaluation for the whole game' },
                        { icon: Target, title: 'Best moves', text: 'Engine suggestions with arrows' },
                        { icon: Swords, title: 'Move ratings', text: 'Inaccuracies, mistakes and blunders' },
                    ].map(({ icon: Icon, title, text }) => (
                        <li
                            key={title}
                            className="flex items-start gap-2.5 rounded-2xl border border-line bg-surface px-3.5 py-3 shadow-sm"
                        >
                            <span className="grid size-8 shrink-0 place-items-center rounded-xl bg-primary/12 text-primary">
                                <Icon aria-hidden className="size-4" />
                            </span>
                            <span>
                                <span className="block text-sm font-semibold text-ink">{title}</span>
                                <span className="block text-xs text-muted">{text}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            </section>
        </Layout>
    );
}
