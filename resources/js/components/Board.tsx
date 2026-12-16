import type { CSSProperties } from 'react';
import { Chessboard } from 'react-chessboard';
import ClassificationIcon from '@/components/ClassificationIcon';
import { classificationStyles, squarePosition, uciSquares } from '@/lib/chess';
import type { MoveClassification } from '@/types';

interface BoardProps {
    fen: string;
    orientation: 'white' | 'black';
    bestMoveUci: string | null;
    lastMoveUci?: string | null;
    classification?: MoveClassification | null;
}

export default function Board({
    fen,
    orientation,
    bestMoveUci,
    lastMoveUci = null,
    classification = null,
}: BoardProps) {
    const best = uciSquares(bestMoveUci);
    const last = uciSquares(lastMoveUci);
    const style = classification !== null ? classificationStyles[classification] : null;

    const squareStyles: Record<string, CSSProperties> = {};

    if (last !== null) {
        squareStyles[last.from] = { boxShadow: 'inset 0 0 0 3px rgba(99, 102, 241, 0.55)' };
        squareStyles[last.to] =
            style !== null
                ? { backgroundColor: style.boardColor }
                : { backgroundColor: 'rgba(99, 102, 241, 0.22)' };
    }

    // Badge on the destination square of the last move, so the evaluation is
    // visible right at the piece (not only in the move list).
    const badge = last !== null && style !== null ? squarePosition(last.to, orientation) : null;

    return (
        <div className="relative w-full">
            <Chessboard
                options={{
                    position: fen,
                    boardOrientation: orientation,
                    allowDragging: false,
                    allowDrawingArrows: false,
                    showAnimations: true,
                    animationDurationInMs: 150,
                    squareStyles,
                    arrows:
                        best !== null
                            ? [{ startSquare: best.from, endSquare: best.to, color: 'rgba(16, 185, 129, 0.85)' }]
                            : [],
                }}
            />

            {badge !== null && style !== null && classification !== null && (
                <span
                    aria-label={`Move classification: ${classification}`}
                    title={classification}
                    className="pointer-events-none absolute z-10 grid size-5 place-items-center rounded-full bg-white shadow-md ring-1 ring-black/10 sm:size-6 dark:bg-slate-900 dark:ring-white/20"
                    style={{
                        left: `calc(${badge.left}% + 3px)`,
                        top: `calc(${badge.top}% + 3px)`,
                        color: style.badgeColor,
                    }}
                >
                    <ClassificationIcon classification={classification} className="size-3.5 sm:size-4" />
                </span>
            )}
        </div>
    );
}
