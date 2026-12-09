<?php

namespace App\Reminder\Application;

use App\Reminder\Application\Port\PlannedReminderWriter;
use App\Reminder\Application\Port\RemindableInvoiceReader;
use App\Reminder\Application\Port\ScenarioReader;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Domain\ReminderStatus;
use App\Reminder\Domain\SendMode;

/**
 * Prépare les relances du jour pour une entreprise.
 * Lancé deux fois le même jour, il ne prépare rien de plus (voir RemindableInvoiceReader).
 */
final class PrepareDueReminders
{
    public function __construct(
        private readonly RemindableInvoiceReader $invoices,
        private readonly ScenarioReader $scenarios,
        private readonly PlannedReminderWriter $reminders,
        private readonly NextReminderPolicy $policy,
        private readonly ReminderRenderer $renderer,
    ) {
    }

    public function __invoke(int $companyId, \DateTimeImmutable $today): PreparationReport
    {
        $report = new PreparationReport();

        $scenario = $this->scenarios->findDefault($companyId);
        if (null === $scenario) {
            return $report;
        }

        foreach ($this->invoices->findForCompany($companyId) as $invoice) {
            $decision = $this->policy->decide($invoice->snapshot, $scenario, $today);

            if (null === $decision->step) {
                \assert(null !== $decision->reason);
                $report->skipped[$invoice->snapshot->invoiceId] = $decision->reason;
                continue;
            }

            $text = $this->renderer->render($invoice, $decision->step->subject, $decision->step->body, $today);

            $planned = new PlannedReminder(
                invoiceId: $invoice->snapshot->invoiceId,
                stepId: $decision->step->id,
                subject: $text['subject'],
                body: $text['body'],
                status: SendMode::AfterValidation === $decision->step->sendMode
                    ? ReminderStatus::AwaitingValidation
                    : ReminderStatus::Scheduled,
            );

            $this->reminders->save($planned);
            $report->planned[] = $planned;
        }

        return $report;
    }
}
