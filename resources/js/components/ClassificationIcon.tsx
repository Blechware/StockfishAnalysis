import { Check, OctagonX, Star, TriangleAlert, X } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { MoveClassification } from '@/types';

/**
 * Icon per move classification. A future `brilliant` case would map to
 * `Sparkles` here (plus an entry in classificationStyles).
 */
const icons: Record<MoveClassification, LucideIcon> = {
    best: Star,
    good: Check,
    inaccuracy: TriangleAlert,
    mistake: X,
    blunder: OctagonX,
};

interface ClassificationIconProps {
    classification: MoveClassification;
    className?: string;
}

export default function ClassificationIcon({ classification, className }: ClassificationIconProps) {
    const Icon = icons[classification];

    return (
        <Icon
            aria-hidden
            className={className}
            strokeWidth={2.5}
            fill={classification === 'best' ? 'currentColor' : 'none'}
        />
    );
}
