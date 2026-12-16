<?php

namespace App\Enums;

enum MoveClassification: string
{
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
            self::Best => 'Best move',
            self::Good => 'Good move',
            self::Inaccuracy => 'Inaccuracy',
            self::Mistake => 'Mistake',
            self::Blunder => 'Blunder',
        };
    }

    /**
     * Short symbol used in the move list.
     */
    public function symbol(): string
    {
        return match ($this) {
            self::Best => '★',
            self::Good => '✓',
            self::Inaccuracy => '?!',
            self::Mistake => '?',
            self::Blunder => '??',
        };
    }
}
