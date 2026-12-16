import type { CSSProperties } from 'react';
import { Chessboard } from 'react-chessboard';
import ClassificationIcon from '@/components/ClassificationIcon';
import { squarePosition, uciSquares } from '@/lib/chess';
import { CLASSIFICATION_META } from '@/lib/classification';
import type { MoveClassification } from '@/types';

interface BoardProps {
    fen: string;
    orientation: 'white' | 'black';
    bestMoveUci: string | null;
    lastMoveUci?: string | null;
    classification?: MoveClassification | null;
    showBestMove?: boolean;
}

export default function Board({
    fen,
    orientation,
    bestMoveUci,
    lastMoveUci = null,
    classification = null,
    showBestMove = true,
}: BoardProps) {
    const best = uciSquares(bestMoveUci);
    const last = uciSquares(lastMoveUci);
    const meta = classification !== null ? CLASSIFICATION_META[classification] : null;

    const squareStyles: Record<string, CSSProperties> = {};

    if (last !== null) {
        squareStyles[last.from] = { boxShadow: 'inset 0 0 0 3px rgba(79, 70, 229, 0.45)' };
        squareStyles[last.to] =
            meta !== null
                ? { backgroundColor: meta.boardColor }
                : { backgroundColor: 'rgba(79, 70, 229, 0.22)' };
    }

    // Badge on the destination square of the last move, so the rating is
    // visible right at the piece (not only in the move list).
    const badge = last !== null && meta !== null ? squarePosition(last.to, orientation) : null;

    return (
        <div className="relative w-full overflow-hidden rounded-2xl border border-line bg-surface p-1.5 shadow-sm">
            <div className="overflow-hidden rounded-xl">
                <Chessboard
                    options={{
                        position: fen,
                        boardOrientation: orientation,
                        allowDragging: false,
                        allowDrawingArrows: false,
                        showAnimations: true,
                        animationDurationInMs: 150,
                        showNotation: true,
                        darkSquareStyle: { backgroundColor: '#769656' },
                        lightSquareStyle: { backgroundColor: '#F4F7F0' },
                        darkSquareNotationStyle: { color: 'rgba(244, 247, 240, 0.75)', fontSize: 11, fontWeight: 600 },
                        lightSquareNotationStyle: { color: 'rgba(118, 150, 86, 0.9)', fontSize: 11, fontWeight: 600 },
                        squareStyles,
                        arrows:
                            showBestMove && best !== null
                                ? [{ startSquare: best.from, endSquare: best.to, color: 'rgba(79, 70, 229, 0.8)' }]
                                : [],
                    }}
                />
            </div>

            {badge !== null && meta !== null && classification !== null && (
                <span
                    aria-label={`Move classification: ${meta.label}`}
                    title={meta.label}
                    className="pointer-events-none absolute z-10 grid size-5 place-items-center rounded-full bg-surface shadow-md ring-1 ring-black/10 sm:size-6 dark:ring-white/20"
                    style={{
                        left: `calc(${badge.left}% + 3px)`,
                        top: `calc(${badge.top}% + 3px)`,
                        color: meta.color,
                    }}
                >
                    <ClassificationIcon classification={classification} className="size-3.5 sm:size-4" />
                </span>
            )}
        </div>
    );
}
