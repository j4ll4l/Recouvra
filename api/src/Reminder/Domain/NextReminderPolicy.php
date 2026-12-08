<?php

namespace App\Reminder\Domain;

/**
 * Décide quelle relance envoyer pour une facture.
 *
 * R1 : seules les factures `overdue` ou `reminded` sont relancées
 * R2 : une étape déjà envoyée ne repart jamais
 * R3 : si plusieurs étapes sont dues, seule la plus avancée part ;
 *      une étape antérieure à la dernière envoyée ne part jamais
 * R4 : client sans email → rien (signalé seulement si une étape était due)
 * R5 : relances suspendues → rien
 * R6 : reste dû à 0 → rien
 */
final class NextReminderPolicy
{
    private const REMINDABLE_STATUSES = ['overdue', 'reminded'];

    public function decide(InvoiceSnapshot $invoice, Scenario $scenario, \DateTimeImmutable $today): Decision
    {
        if (!in_array($invoice->status, self::REMINDABLE_STATUSES, true)) {
            return Decision::skip(SkipReason::NotRemindable); // R1
        }

        if ($invoice->remainingCents <= 0) {
            return Decision::skip(SkipReason::NothingLeftToPay); // R6
        }

        if ($invoice->remindersSuspended) {
            return Decision::skip(SkipReason::Suspended); // R5
        }

        $step = $this->mostAdvancedDueStep($scenario, $this->daysLate($invoice->dueAt, $today));
        if (null === $step || $step->delayDays <= $this->lastSentDelay($invoice, $scenario)) {
            return Decision::skip(SkipReason::NothingDue); // R2 et R3
        }

        if (!$invoice->clientHasEmail) {
            return Decision::skip(SkipReason::NoEmail); // R4
        }

        return Decision::send($step);
    }

    /**
     * Jours entre l'échéance et aujourd'hui (négatif avant l'échéance).
     */
    private function daysLate(\DateTimeImmutable $dueAt, \DateTimeImmutable $today): int
    {
        return (int) $dueAt->setTime(0, 0)->diff($today->setTime(0, 0))->format('%r%a');
    }

    /**
     * La dernière étape dont le délai est atteint (les étapes sont triées par délai).
     */
    private function mostAdvancedDueStep(Scenario $scenario, int $daysLate): ?Step
    {
        $due = null;
        foreach ($scenario->steps as $step) {
            if ($step->delayDays <= $daysLate) {
                $due = $step;
            }
        }

        return $due;
    }

    /**
     * Délai de la plus avancée des étapes déjà envoyées (0 si aucune).
     */
    private function lastSentDelay(InvoiceSnapshot $invoice, Scenario $scenario): int
    {
        $max = 0;
        foreach ($scenario->steps as $step) {
            if (in_array($step->id, $invoice->sentStepIds, true)) {
                $max = max($max, $step->delayDays);
            }
        }

        return $max;
    }
}
