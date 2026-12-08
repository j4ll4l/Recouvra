<?php

namespace App\Reminder\Domain;

/**
 * Une étape d'un scénario : « J+15, ton ferme, envoi automatique ».
 */
final readonly class Step
{
    public function __construct(
        public int $id,
        public int $delayDays,
        public Tone $tone,
        public SendMode $sendMode,
    ) {
        if ($delayDays < 1) {
            throw new \InvalidArgumentException('Le délai d’une étape doit être d’au moins 1 jour.');
        }
    }
}
