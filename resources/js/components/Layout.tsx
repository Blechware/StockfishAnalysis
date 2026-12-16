import type { PropsWithChildren, ReactNode } from 'react';
import { Link } from '@inertiajs/react';

interface LayoutProps extends PropsWithChildren {
    title?: string;
    subtitle?: ReactNode;
}

export default function Layout({ children, title, subtitle }: LayoutProps) {
    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <header className="border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <Link href="/" className="flex items-center gap-2 text-lg font-semibold tracking-tight">
                        <span className="grid size-8 place-items-center rounded-lg bg-slate-900 text-base text-white dark:bg-white dark:text-slate-900">
                            ♞
                        </span>
                        Chess Analysis
                    </Link>
                    <span className="hidden text-sm text-slate-500 sm:block dark:text-slate-400">
                        Stockfish-powered game review
                    </span>
                </div>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8">
                {title !== undefined && (
                    <div className="mb-6">
                        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{title}</h1>
                        {subtitle !== undefined && <p className="mt-1 text-slate-500 dark:text-slate-400">{subtitle}</p>}
                    </div>
                )}
                {children}
            </main>
        </div>
    );
}
