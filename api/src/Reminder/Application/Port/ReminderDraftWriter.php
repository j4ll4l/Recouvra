<?php

namespace App\Reminder\Application\Port;

use App\Reminder\Application\ReminderDraftUnavailable;
use App\Reminder\Domain\Tone;

/**
 * Rédige une relance à partir de faits. Implémenté par l'IA dans src/AI.
 */
interface ReminderDraftWriter
{
    /**
     * @param array<string, string> $facts client, numero, montant_du, echeance, jours_retard…
     *
     * @return array{subject: string, body: string}
     *
     * @throws ReminderDraftUnavailable
     */
    public function write(Tone $tone, array $facts, bool $shorter): array;
}
