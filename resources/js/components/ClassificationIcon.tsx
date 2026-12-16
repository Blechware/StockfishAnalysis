import { Check, OctagonX, Sparkles, Star, TriangleAlert, X, Zap } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { MoveClassification } from '@/types';

const icons: Record<MoveClassification, LucideIcon> = {
    brilliant: Sparkles,
    great: Zap,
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
