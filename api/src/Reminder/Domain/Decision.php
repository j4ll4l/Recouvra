<?php

namespace App\Reminder\Domain;

/**
 * Résultat de NextReminderPolicy pour une facture donnée :
 * soit l'étape de relance à envoyer aujourd'hui, soit la raison pour laquelle rien ne part.
 */
final readonly class Decision
{
    private function __construct(
        public ?Step $step,
        public ?SkipReason $reason,
    ) {
    }

    public static function send(Step $step): self
    {
        return new self($step, null);
    }

    public static function skip(SkipReason $reason): self
    {
        return new self(null, $reason);
    }

    public function shouldSend(): bool
    {
        return null !== $this->step;
    }
}
