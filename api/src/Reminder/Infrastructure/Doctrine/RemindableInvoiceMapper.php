<?php

namespace App\Reminder\Infrastructure\Doctrine;

use App\Entity\Invoice;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Domain\InvoiceSnapshot;

/**
 * Traduit l'entité Doctrine Invoice en objet de la couche Application.
 */
final class RemindableInvoiceMapper
{
    public function toRemindable(Invoice $invoice): RemindableInvoice
    {
        // Toute relance existante compte, quel que soit son statut : pas de doublon possible
        $sentStepIds = [];
        foreach ($invoice->getReminders() as $reminder) {
            $sentStepIds[] = (int) $reminder->getStep()?->getId();
        }

        return new RemindableInvoice(
            new InvoiceSnapshot(
                invoiceId: (int) $invoice->getId(),
                status: (string) $invoice->getStatus(),
                dueAt: $invoice->getDueAt() ?? throw new \LogicException('Facture sans échéance.'),
                remainingCents: $invoice->getRemainingCents(),
                clientHasEmail: '' !== (string) $invoice->getClient()?->getEmail(),
                remindersSuspended: null !== $invoice->getRemindersSuspendedAt(),
                sentStepIds: $sentStepIds,
            ),
            (string) $invoice->getNumber(),
            (string) $invoice->getClient()?->getName(),
            (string) $invoice->getCompany()?->getName(),
        );
    }
}
