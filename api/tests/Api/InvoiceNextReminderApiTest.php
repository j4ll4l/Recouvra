<?php

namespace App\Tests\Api;

use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Factory\UserFactory;

final class InvoiceNextReminderApiTest extends AbstractApiTestCase
{
    public function testInvoiceShowsNextReminder(): void
    {
        // Échue il y a 2 jours : la courtoise (J+3) part demain
        $invoice = $this->invoiceOfMarc(dueAt: '-2 days');

        $this->loginAs('marc@test.fr')->request('GET', '/api/invoices/'.$invoice->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['nextReminder' => [
            'date' => (new \DateTimeImmutable('+1 day'))->format('Y-m-d'),
            'tone' => 'courteous',
            'delayDays' => 3,
        ]]);
    }

    public function testNoNextReminderWhenSuspended(): void
    {
        $invoice = $this->invoiceOfMarc(dueAt: '-2 days', suspended: true);

        $response = $this->loginAs('marc@test.fr')->request('GET', '/api/invoices/'.$invoice->getId())->toArray();

        self::assertArrayHasKey('nextReminder', $response);
        self::assertNull($response['nextReminder']);
    }

    public function testListDoesNotComputeNextReminder(): void
    {
        $this->invoiceOfMarc(dueAt: '-2 days');

        $response = $this->loginAs('marc@test.fr')->request('GET', '/api/invoices')->toArray();

        self::assertArrayNotHasKey('nextReminder', $response['member'][0]);
    }

    private function invoiceOfMarc(string $dueAt, bool $suspended = false): Invoice
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);

        $due = new \DateTimeImmutable($dueAt);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'status' => 'overdue',
            'issuedAt' => $due->modify('-30 days'),
            'dueAt' => $due,
            'remindersSuspendedAt' => $suspended ? new \DateTimeImmutable() : null,
        ]);
    }
}
