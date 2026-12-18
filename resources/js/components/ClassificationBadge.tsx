import { CLASSIFICATION_META } from '@/lib/classification';
import type { MoveClassification } from '@/types';

interface ClassificationBadgeProps {
    classification: MoveClassification;
    className?: string;
    /** Also render the human-readable label (icon + colour + label). */
    withLabel?: boolean;
}

/**
 * One badge for every classification: a symbol, the category colour and an
 * accessible label, so the meaning never depends on colour alone.
 */
export default function ClassificationBadge({
    classification,
    className = '',
    withLabel = false,
}: ClassificationBadgeProps) {
    const meta = CLASSIFICATION_META[classification];

    return (
        <span
            role="img"
            aria-label={meta.label}
            title={meta.label}
            className={`inline-flex items-center justify-center gap-1 rounded-full font-mono text-[10px] leading-none font-semibold ${
                withLabel ? 'px-1.5 py-0.5' : 'size-[18px] shrink-0 p-0'
            } ${className}`}
            style={{ color: meta.color, backgroundColor: `${meta.color}22` }}
        >
            <span aria-hidden>{meta.symbol}</span>
            {withLabel && <span className="font-sans">{meta.label}</span>}
        </span>
    );
}
