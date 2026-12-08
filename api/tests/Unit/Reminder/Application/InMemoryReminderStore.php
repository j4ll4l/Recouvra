<?php

namespace App\Tests\Unit\Reminder\Application;

use App\Reminder\Application\PlannedReminder;
use App\Reminder\Application\Port\PlannedReminderWriter;
use App\Reminder\Application\Port\RemindableInvoiceReader;
use App\Reminder\Application\Port\ScenarioReader;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Domain\InvoiceSnapshot;
use App\Reminder\Domain\Scenario;

/**
 * Adaptateur en mémoire des trois ports, pour les tests.
 */
final class InMemoryReminderStore implements RemindableInvoiceReader, ScenarioReader, PlannedReminderWriter
{
    /** @var list<PlannedReminder> */
    public array $saved = [];

    /**
     * @param list<RemindableInvoice> $invoices
     */
    public function __construct(
        private readonly array $invoices,
        private readonly ?Scenario $scenario,
    ) {
    }

    public function findForCompany(int $companyId): array
    {
        return array_map($this->withSavedSteps(...), $this->invoices);
    }

    public function findDefault(int $companyId): ?Scenario
    {
        return $this->scenario;
    }

    public function save(PlannedReminder $reminder): void
    {
        $this->saved[] = $reminder;
    }

    /**
     * Comme le fera l'adaptateur Doctrine : une relance déjà préparée compte dans sentStepIds.
     */
    private function withSavedSteps(RemindableInvoice $invoice): RemindableInvoice
    {
        $snapshot = $invoice->snapshot;
        $savedStepIds = [];
        foreach ($this->saved as $reminder) {
            if ($reminder->invoiceId === $snapshot->invoiceId) {
                $savedStepIds[] = $reminder->stepId;
            }
        }

        return new RemindableInvoice(
            new InvoiceSnapshot(
                invoiceId: $snapshot->invoiceId,
                status: $snapshot->status,
                dueAt: $snapshot->dueAt,
                remainingCents: $snapshot->remainingCents,
                clientHasEmail: $snapshot->clientHasEmail,
                remindersSuspended: $snapshot->remindersSuspended,
                sentStepIds: [...$snapshot->sentStepIds, ...$savedStepIds],
            ),
            $invoice->number,
            $invoice->clientName,
            $invoice->companyName,
        );
    }
}
