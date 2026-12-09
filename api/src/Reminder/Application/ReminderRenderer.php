<?php

namespace App\Reminder\Application;

use App\Reminder\Domain\ClientType;
use App\Reminder\Domain\LatePenaltyCalculator;
use App\Reminder\Domain\ReminderTemplate;

/**
 * Rédige l'objet et le texte d'une relance pour une facture, à une date donnée.
 */
final class ReminderRenderer
{
    public function __construct(private readonly LatePenaltyCalculator $penalties)
    {
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function render(RemindableInvoice $invoice, string $subject, string $body, \DateTimeImmutable $today): array
    {
        // Les clients sont des professionnels pas encore de type de client en base
        $penalty = $this->penalties->compute(
            $invoice->snapshot->remainingCents,
            $invoice->snapshot->dueAt,
            $today,
            ClientType::Professional,
        );
        $variables = ReminderVariables::for($invoice, $today, $penalty);

        return [
            'subject' => ReminderTemplate::render($subject, $variables),
            'body' => ReminderTemplate::render($body, $variables),
        ];
    }
}
