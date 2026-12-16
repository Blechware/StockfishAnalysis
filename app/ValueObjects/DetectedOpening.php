<?php

namespace App\ValueObjects;

final readonly class DetectedOpening
{
    public function __construct(
        public string $eco,
        public string $name,
        public int $ply,
    ) {}
}
