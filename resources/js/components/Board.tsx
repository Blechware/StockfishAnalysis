import { Chessboard } from 'react-chessboard';
import { uciSquares } from '@/lib/chess';

interface BoardProps {
    fen: string;
    orientation: 'white' | 'black';
    bestMoveUci: string | null;
}

export default function Board({ fen, orientation, bestMoveUci }: BoardProps) {
    const squares = uciSquares(bestMoveUci);

    return (
        <div className="w-full">
            <Chessboard
                options={{
                    position: fen,
                    boardOrientation: orientation,
                    allowDragging: false,
                    allowDrawingArrows: false,
                    showAnimations: true,
                    animationDurationInMs: 150,
                    arrows: squares !== null ? [{ startSquare: squares.from, endSquare: squares.to, color: 'rgba(16, 185, 129, 0.85)' }] : [],
                }}
            />
        </div>
    );
}
