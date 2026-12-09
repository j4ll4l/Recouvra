<?php

namespace App\Reminder\Infrastructure\Doctrine;

use App\Entity\Invoice;
use App\Reminder\Application\Port\RemindableInvoiceReader;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Domain\InvoiceSnapshot;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineRemindableInvoiceReader implements RemindableInvoiceReader
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function findForCompany(int $companyId): array
    {
        // Une seule requête : client, entreprise, paiements et relances chargés avec la facture.
        // Les repositories ne passent pas par CompanyExtension : on filtre l'entreprise à la main.
        /** @var list<Invoice> $invoices */
        $invoices = $this->em->createQueryBuilder()
            ->select('i', 'cl', 'co', 'p', 'r')
            ->from(Invoice::class, 'i')
            ->join('i.client', 'cl')
            ->join('i.company', 'co')
            ->leftJoin('i.payments', 'p')
            ->leftJoin('i.reminders', 'r')
            ->where('co.id = :company')
            ->andWhere('i.status IN (:statuses)')
            ->setParameter('company', $companyId)
            ->setParameter('statuses', ['overdue', 'reminded'])
            ->getQuery()
            ->getResult();

        return array_map($this->toRemindable(...), $invoices);
    }

    private function toRemindable(Invoice $invoice): RemindableInvoice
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
