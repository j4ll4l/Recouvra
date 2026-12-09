<?php

namespace App\Reminder\Application;

use App\Reminder\Domain\Days;
use App\Reminder\Domain\LatePenalty;

/**
 * Valeurs des variables {…} pour une facture, au format français.
 */
final class ReminderVariables
{
    /** Espace insécable : « 2 400,00 € » ne sera jamais coupé en fin de ligne */
    private const NBSP = "\u{00A0}";

    /**
     * @return array<string, string>
     */
    public static function for(RemindableInvoice $invoice, \DateTimeImmutable $today, LatePenalty $penalty): array
    {
        $snapshot = $invoice->snapshot;

        return [
            'client' => $invoice->clientName,
            'numero' => $invoice->number,
            'montant_du' => self::money($snapshot->remainingCents),
            'echeance' => $snapshot->dueAt->format('d/m/Y'),
            'jours_retard' => (string) max(0, Days::between($snapshot->dueAt, $today)),
            'penalites' => self::money($penalty->penaltyCents),
            'indemnite' => self::money($penalty->indemnityCents),
            'total_exigible' => self::money($penalty->totalCents),
            'entreprise' => $invoice->companyName,
        ];
    }

    public static function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', self::NBSP).self::NBSP.'€';
    }
}
