<?php

namespace App\Reminder\Infrastructure;

use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Application\PrepareDueReminders;
use App\Repository\CompanyRepository;
use App\Repository\InvoiceRepository;
use App\Repository\ReminderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * La tournée du jour, en 3 étapes :
 * 1. factures arrivées à échéance → en retard ;
 * 2. relances du jour préparées, entreprise par entreprise ;
 * 3. un SendReminder par relance prête.
 */
final class DailyReminderRun
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvoiceRepository $invoices,
        private readonly CompanyRepository $companies,
        private readonly ReminderRepository $reminders,
        private readonly PrepareDueReminders $prepare,
        private readonly WorkflowInterface $invoiceStateMachine,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function run(\DateTimeImmutable $today, bool $dryRun = false): DailyRunReport
    {
        $report = new DailyRunReport();
        $connection = $this->em->getConnection();
        $connection->beginTransaction();

        try {
            foreach ($this->invoices->findIssuedDueBefore($today) as $invoice) {
                $this->invoiceStateMachine->apply($invoice, 'become_overdue');
                $report->overdueInvoices[] = (string) $invoice->getNumber();
            }
            $this->em->flush();

            foreach ($this->companies->findAll() as $company) {
                $report->preparations[(string) $company->getName()] = ($this->prepare)((int) $company->getId(), $today);
            }

            $report->scheduledIds = $this->reminders->findScheduledIds();

            if ($dryRun) {
                // Simulation : tout ce qui a été écrit pendant la tournée est annulé
                $connection->rollBack();

                return $report;
            }

            $connection->commit();
        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $e;
        }

        // Après le commit seulement : le worker doit trouver les relances en base
        foreach ($report->scheduledIds as $id) {
            $this->bus->dispatch(new SendReminder($id));
        }

        return $report;
    }
}
