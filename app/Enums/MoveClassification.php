<?php

namespace App\Enums;

enum MoveClassification: string
{
    case Brilliant = 'brilliant';
    case Great = 'great';
    case Best = 'best';
    case Good = 'good';
    case Inaccuracy = 'inaccuracy';
    case Mistake = 'mistake';
    case Blunder = 'blunder';

    /**
     * Human readable label for the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Brilliant => 'Brilliant move',
            self::Great => 'Great move',
            self::Best => 'Best move',
            self::Good => 'Good move',
            self::Inaccuracy => 'Inaccuracy',
            self::Mistake => 'Mistake',
            self::Blunder => 'Blunder',
        };
    }

    /**
     * Classic chess annotation mark.
     */
    public function symbol(): string
    {
        return match ($this) {
            self::Brilliant => '!!',
            self::Great => '!',
            self::Best => '★',
            self::Good => '✓',
            self::Inaccuracy => '?!',
            self::Mistake => '?',
            self::Blunder => '??',
        };
    }
}
