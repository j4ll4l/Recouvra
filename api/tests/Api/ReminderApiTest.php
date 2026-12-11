<?php

namespace App\Tests\Api;

use App\Entity\Company;
use App\Entity\Invoice;
use App\Entity\Reminder;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Factory\UserFactory;

final class ReminderApiTest extends AbstractApiTestCase
{
    public function testListsRemindersOfAnInvoice(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company);
        $this->reminder($invoice, 'sent', 3);
        $this->reminder($invoice, 'sent', 15);
        $this->reminder($this->invoice($company), 'sent', 3); // une autre facture

        $this->loginAs('marc@test.fr')->request('GET', '/api/reminders?invoice=/api/invoices/'.$invoice->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 2]);
    }

    public function testFormalNoticeCanBeValidated(): void
    {
        $reminder = $this->reminder($this->invoice($this->company()), 'awaiting_validation', 30);

        $this->loginAs('marc@test.fr')->request('POST', "/api/reminders/{$reminder->getId()}/validate");

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['status' => 'scheduled', 'step' => ['delayDays' => 30, 'tone' => 'formal_notice']]);
        self::assertNotNull($this->loginAs('marc@test.fr')->request('GET', "/api/reminders/{$reminder->getId()}")->toArray()['validatedAt'] ?? null);
    }

    public function testSentReminderCannotBeValidatedOrCancelled(): void
    {
        $reminder = $this->reminder($this->invoice($this->company()), 'sent', 3);
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', "/api/reminders/{$reminder->getId()}/validate");
        self::assertResponseStatusCodeSame(422);

        $client->request('POST', "/api/reminders/{$reminder->getId()}/cancel");
        self::assertResponseStatusCodeSame(422);
    }

    public function testScheduledReminderCanBeCancelled(): void
    {
        $reminder = $this->reminder($this->invoice($this->company()), 'scheduled', 3);

        $this->loginAs('marc@test.fr')->request('POST', "/api/reminders/{$reminder->getId()}/cancel");

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['status' => 'cancelled']);
    }

    public function testRemindersOfAnotherCompanyAreInvisible(): void
    {
        $this->company();
        $other = CompanyFactory::createOne();
        $reminder = $this->reminder($this->invoice($other), 'awaiting_validation', 30);
        $client = $this->loginAs('marc@test.fr');

        $client->request('GET', "/api/reminders/{$reminder->getId()}");
        self::assertResponseStatusCodeSame(404);

        $client->request('POST', "/api/reminders/{$reminder->getId()}/validate");
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/api/reminders');
        self::assertJsonContains(['totalItems' => 0]);
    }

    public function testReminderEmbedsInvoiceNumberAndClientName(): void
    {
        $invoice = $this->invoice($this->company());
        $this->reminder($invoice, 'sent', 3);

        $data = $this->loginAs('marc@test.fr')->request('GET', '/api/reminders')->toArray();
        $embedded = $data['member'][0]['invoice'];

        self::assertSame($invoice->getNumber(), $embedded['number']);
        self::assertSame($invoice->getClient()->getName(), $embedded['client']['name']);
        self::assertArrayNotHasKey('nextReminder', $embedded);
    }

    private function company(): Company
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        return $company;
    }

    private function invoice(Company $company): Invoice
    {
        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'status' => 'overdue',
        ]);
    }

    private function reminder(Invoice $invoice, string $status, int $delayDays): Reminder
    {
        $scenario = ReminderScenarioFactory::createOne(['company' => $invoice->getCompany(), 'isDefault' => false]);
        $step = match ($delayDays) {
            3 => ReminderStepFactory::new()->courteous(),
            15 => ReminderStepFactory::new()->firm(),
            default => ReminderStepFactory::new()->formalNotice(),
        };

        return ReminderFactory::createOne([
            'invoice' => $invoice,
            'step' => $step->create(['scenario' => $scenario]),
            'status' => $status,
            'sentAt' => 'sent' === $status ? new \DateTimeImmutable('-1 day') : null,
        ]);
    }

    public function testListsRemindersOfAClientAcrossInvoices(): void
    {
        $company = $this->company();
        $client = ClientFactory::createOne(['company' => $company]);
        $f1 = InvoiceFactory::createOne(['company' => $company, 'client' => $client, 'status' => 'overdue']);
        $f2 = InvoiceFactory::createOne(['company' => $company, 'client' => $client, 'status' => 'overdue']);
        $this->reminder($f1, 'sent', 3);
        $this->reminder($f2, 'sent', 3);
        $this->reminder($this->invoice($company), 'sent', 3); // autre client

        $this->loginAs('marc@test.fr')->request('GET', '/api/reminders?invoice.client=/api/clients/'.$client->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 2]);
    }

    public function testClientFilterOnAnotherCompanyReturnsNothing(): void
    {
        $this->company();
        $otherInvoice = $this->invoice(CompanyFactory::createOne());
        $this->reminder($otherInvoice, 'sent', 3);

        $this->loginAs('marc@test.fr')->request('GET', '/api/reminders?invoice.client=/api/clients/'.$otherInvoice->getClient()->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 0]);
    }
}
