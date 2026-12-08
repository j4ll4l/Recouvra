<?php

namespace App\Reminder\Domain;

final readonly class LatePenalty
{
    public function __construct(
        /** Jours pris en compte dans le calcul */
        public int $days,
        /** Taux annuel appliqué, en % */
        public float $rate,
        public int $penaltyCents,
        public int $indemnityCents,
        public int $totalCents,
        /** Le taux du contrat était sous le minimum légal : le minimum a été appliqué */
        public bool $belowMinimum,
    ) {
    }
}
