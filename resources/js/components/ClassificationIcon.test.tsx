import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import ClassificationIcon from './ClassificationIcon';
import type { MoveClassification } from '@/types';

const classifications: MoveClassification[] = [
    'brilliant',
    'great',
    'best',
    'good',
    'inaccuracy',
    'mistake',
    'blunder',
];

describe('ClassificationIcon', () => {
    it.each(classifications)('renders an svg for %s', (classification) => {
        const html = renderToStaticMarkup(<ClassificationIcon classification={classification} />);

        expect(html).toContain('<svg');
    });

    it('fills the star for the best move', () => {
        const html = renderToStaticMarkup(<ClassificationIcon classification="best" />);

        expect(html).toContain('fill="currentColor"');
    });

    it('does not fill the other icons', () => {
        const html = renderToStaticMarkup(<ClassificationIcon classification="blunder" />);

        expect(html).toContain('fill="none"');
    });
});
