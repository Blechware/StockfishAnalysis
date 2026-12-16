import { useSyncExternalStore } from 'react';

export type Theme = 'light' | 'dark';

const STORAGE_KEY = 'knightly-theme';
const listeners = new Set<() => void>();

function currentTheme(): Theme {
    if (typeof document === 'undefined') {
        return 'light';
    }

    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

function applyTheme(theme: Theme, persist: boolean): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.classList.toggle('dark', theme === 'dark');

    if (persist) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            // Storage can be unavailable (private mode); the theme still applies.
        }
    }

    for (const listener of listeners) {
        listener();
    }
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

// Follow the OS preference until the user picks a theme explicitly.
if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
        let stored: string | null = null;

        try {
            stored = localStorage.getItem(STORAGE_KEY);
        } catch {
            // Ignore unavailable storage.
        }

        if (stored === null) {
            applyTheme(event.matches ? 'dark' : 'light', false);
        }
    });
}

/**
 * Shared light/dark state. The initial class is set by an inline script in the
 * Blade template, so the first render already matches what the user sees.
 */
export function useTheme() {
    const theme = useSyncExternalStore(subscribe, currentTheme, () => 'light' as const);

    return {
        theme,
        isDark: theme === 'dark',
        setTheme: (next: Theme) => applyTheme(next, true),
        toggleTheme: () => applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true),
    };
}
