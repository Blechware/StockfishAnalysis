import { Moon, Sun } from 'lucide-react';
import { useTheme } from '@/hooks/useTheme';

interface ThemeToggleProps {
    className?: string;
    /** Render the current mode as text next to the icon. */
    withLabel?: boolean;
}

export default function ThemeToggle({ className = '', withLabel = false }: ThemeToggleProps) {
    const { isDark, toggleTheme } = useTheme();

    return (
        <button
            type="button"
            onClick={toggleTheme}
            role="switch"
            aria-checked={isDark}
            aria-label={isDark ? 'Switch to light mode' : 'Switch to dark mode'}
            title={isDark ? 'Light mode' : 'Dark mode'}
            className={`inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-sm font-medium text-muted transition hover:border-primary/40 hover:text-ink ${className}`}
        >
            <span className="relative grid size-4 place-items-center" aria-hidden>
                {isDark ? <Moon className="size-4" /> : <Sun className="size-4" />}
            </span>
            {withLabel && <span>{isDark ? 'Dark' : 'Light'}</span>}
        </button>
    );
}
