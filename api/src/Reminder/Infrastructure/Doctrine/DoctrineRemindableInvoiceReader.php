<?php

namespace App\Reminder\Infrastructure\Doctrine;

use App\Entity\Invoice;
use App\Reminder\Application\Port\RemindableInvoiceReader;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineRemindableInvoiceReader implements RemindableInvoiceReader
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly RemindableInvoiceMapper $mapper)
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

        return array_map($this->mapper->toRemindable(...), $invoices);
    }
}
