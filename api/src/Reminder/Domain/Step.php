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
        /** Modèle de l'objet, avec des variables comme {numero} */
        public string $subject,
        /** Modèle du texte */
        public string $body,
    ) {
        if ($delayDays < 1) {
            throw new \InvalidArgumentException('Le délai d’une étape doit être d’au moins 1 jour.');
        }
    }
}
