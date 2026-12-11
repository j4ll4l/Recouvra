<?php

namespace App\Tests\Api;

use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\UserFactory;

final class InvoiceRemindersApiTest extends AbstractApiTestCase
{
    public function testRemindersCanBeSuspendedThenResumed(): void
    {
        $invoice = $this->invoiceOfMarc();
        $client = $this->loginAs('marc@test.fr');

        $suspended = $client->request('POST', "/api/invoices/{$invoice->getId()}/suspend-reminders")->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($suspended['remindersSuspendedAt'] ?? null);

        $resumed = $client->request('POST', "/api/invoices/{$invoice->getId()}/resume-reminders")->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertNull($resumed['remindersSuspendedAt'] ?? null);
    }

    public function testSuspendingTwiceKeepsTheOriginalDate(): void
    {
        $invoice = $this->invoiceOfMarc(suspendedAt: new \DateTimeImmutable('2026-12-02 10:00'));

        $response = $this->loginAs('marc@test.fr')
            ->request('POST', "/api/invoices/{$invoice->getId()}/suspend-reminders")
            ->toArray();

        self::assertStringStartsWith('2026-12-02', $response['remindersSuspendedAt']);
    }

    public function testInvoiceOfAnotherCompanyIsNotFound(): void
    {
        $this->invoiceOfMarc();
        $other = CompanyFactory::createOne();
        $otherInvoice = InvoiceFactory::createOne(['company' => $other, 'client' => ClientFactory::createOne(['company' => $other])]);

        $this->loginAs('marc@test.fr')->request('POST', "/api/invoices/{$otherInvoice->getId()}/suspend-reminders");

        self::assertResponseStatusCodeSame(404);
    }

    public function testListsOnlyInvoicesWithSuspendedReminders(): void
    {
        $suspended = $this->invoiceOfMarc(new \DateTimeImmutable());
        InvoiceFactory::createOne([
            'company' => $suspended->getCompany(),
            'client' => $suspended->getClient(),
            'status' => 'reminded',
        ]);

        $data = $this->loginAs('marc@test.fr')->request('GET', '/api/invoices?exists[remindersSuspendedAt]=true')->toArray();

        self::assertSame(1, $data['totalItems']);
        self::assertSame($suspended->getId(), $data['member'][0]['id']);
    }

    private function invoiceOfMarc(?\DateTimeImmutable $suspendedAt = null): Invoice
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'status' => 'reminded',
            'remindersSuspendedAt' => $suspendedAt,
        ]);
    }
}
