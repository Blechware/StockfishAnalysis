import type { PropsWithChildren, ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import ThemeToggle from '@/components/ThemeToggle';

interface LayoutProps extends PropsWithChildren {
    title?: string;
    subtitle?: ReactNode;
}

export default function Layout({ children, title, subtitle }: LayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-page text-ink">
            <a
                href="#main"
                className="sr-only rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 dark:text-[#111322]"
            >
                Skip to content
            </a>

            <header className="sticky top-0 z-40 border-b border-line bg-surface/85 backdrop-blur">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <Link href="/" className="group flex items-center gap-2.5">
                        <span className="grid size-9 place-items-center rounded-2xl bg-primary text-lg text-white shadow-sm transition group-hover:scale-105 dark:text-[#111322]">
                            <span aria-hidden>♞</span>
                        </span>
                        <span className="flex flex-col leading-none">
                            <span className="font-display text-lg font-extrabold tracking-tight text-ink">Knightly</span>
                            <span className="hidden text-[11px] font-medium text-muted sm:block">
                                your playful chess coach
                            </span>
                        </span>
                    </Link>

                    <div className="flex items-center gap-2">
                        <span className="hidden rounded-full border border-line bg-page px-3 py-1.5 text-xs font-medium text-muted md:block">
                            Stockfish-powered game review
                        </span>
                        <ThemeToggle />
                    </div>
                </div>
            </header>

            <main id="main" className="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
                {title !== undefined && (
                    <div className="mb-6">
                        <h1 className="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{title}</h1>
                        {subtitle !== undefined && <p className="mt-1 text-muted">{subtitle}</p>}
                    </div>
                )}
                {children}
            </main>

            <footer className="border-t border-line py-4">
                <p className="mx-auto max-w-7xl px-4 text-center text-[11px] text-muted sm:px-6">
                    Knightly · a friendly face for Stockfish analysis
                </p>
            </footer>
        </div>
    );
}
