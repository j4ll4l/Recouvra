<?php

namespace App\Reminder\Domain;

/**
 * Prochaine relance d'une facture, quelle étape et à quelle date.
 */
final readonly class UpcomingReminder
{
    public function __construct(
        public Step $step,
        public \DateTimeImmutable $date,
    ) {
    }
}
