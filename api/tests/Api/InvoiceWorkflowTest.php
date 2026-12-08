<?php

namespace App\Tests\Api;

use ApiPlatform\Test\Client;
use App\Entity\Company;
use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\UserFactory;
use App\Repository\AuditLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class InvoiceWorkflowTest extends AbstractApiTestCase
{
    private ?Company $company = null;

    public function testPartialPaymentKeepsStatusAndFullPaymentMarksPaid(): void
    {
        $invoice = $this->createInvoice('overdue');
        $client = $this->loginAs('marc@test.fr');

        $this->pay($client, $invoice, 20000);  // 200 € sur 1 200 €
        self::assertSame('overdue', $this->statusOf($invoice));

        $this->pay($client, $invoice, 100000); // les 1 000 € restants
        self::assertSame('paid', $this->statusOf($invoice));
    }

    public function testPaymentOfPaidInvoiceCannotBeDeleted(): void
    {
        $invoice = $this->createInvoice('overdue');
        $client = $this->loginAs('marc@test.fr');
        $paymentIri = $this->pay($client, $invoice, 120000);

        $client->request('DELETE', $paymentIri);

        self::assertResponseStatusCodeSame(422);
    }

    public function testNewInvoiceWithPastDueDateStartsOverdue(): void
    {
        $customer = ClientFactory::createOne(['company' => $this->company()]);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'client' => '/api/clients/'.$customer->getId(),
                'number' => 'F-TEST-0001',
                'amountHtCents' => 100000,
                'amountTtcCents' => 120000,
                'issuedAt' => '2026-10-01',
                'dueAt' => '2026-10-31',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['status' => 'overdue']);
    }

    public function testDisputeReturnsNextAvailableActions(): void
    {
        $invoice = $this->createInvoice('overdue');

        $this->loginAs('marc@test.fr')->request('POST', "/api/invoices/{$invoice->getId()}/dispute");

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['status' => 'disputed', 'availableTransitions' => ['resolve_dispute', 'write_off']]);
    }

    public function testWriteOffOnPaidInvoiceIsRejected(): void
    {
        $invoice = $this->createInvoice('paid');

        $this->loginAs('marc@test.fr')->request('POST', "/api/invoices/{$invoice->getId()}/write-off");

        self::assertResponseStatusCodeSame(422);
        self::assertSame('paid', $this->statusOf($invoice));
    }

    public function testCannotChangeStatusOfAnotherCompanysInvoice(): void
    {
        $invoice = $this->createInvoice('overdue');
        UserFactory::createOne(['email' => 'julie@test.fr', 'company' => CompanyFactory::createOne()]);

        $this->loginAs('julie@test.fr')->request('POST', "/api/invoices/{$invoice->getId()}/dispute");

        self::assertResponseStatusCodeSame(404);
        self::assertSame('overdue', $this->statusOf($invoice));
    }

    public function testPatchCannotChangeStatus(): void
    {
        $invoice = $this->createInvoice('overdue');

        $this->loginAs('marc@test.fr')->request('PATCH', "/api/invoices/{$invoice->getId()}", [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['status' => 'paid'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('overdue', $this->statusOf($invoice));
    }

    public function testStatusChangeIsWrittenToAuditLog(): void
    {
        $invoice = $this->createInvoice('overdue');

        $this->loginAs('marc@test.fr')->request('POST', "/api/invoices/{$invoice->getId()}/dispute");

        $log = static::getContainer()->get(AuditLogRepository::class)
            ->findOneBy(['action' => 'invoice.updated', 'entityId' => $invoice->getId()]);
        self::assertNotNull($log);
        self::assertSame(['old' => 'overdue', 'new' => 'disputed'], $log->getData()['status'] ?? null);
    }

    public function testCommandMarksOnlyIssuedInvoicesPastDue(): void
    {
        $late = $this->createInvoice('issued', '2026-12-01');
        $notYetDue = $this->createInvoice('issued', '2026-12-20');
        $alreadyPaid = $this->createInvoice('paid', '2026-12-01');

        $tester = new CommandTester((new Application(self::bootKernel()))->find('app:invoices:mark-overdue'));
        $tester->execute(['--date' => '2026-12-10']);

        $tester->assertCommandIsSuccessful();
        self::assertSame('overdue', $this->statusOf($late));
        self::assertSame('issued', $this->statusOf($notYetDue));
        self::assertSame('paid', $this->statusOf($alreadyPaid));
    }

    /**
     * Une seule entreprise par test, avec l'utilisateur marc@test.fr.
     */
    private function company(): Company
    {
        if (null === $this->company) {
            $this->company = CompanyFactory::createOne();
            UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $this->company]);
        }

        return $this->company;
    }

    /**
     * Facture de 1 200 € TTC.
     */
    private function createInvoice(string $status, string $dueAt = '2026-11-15'): Invoice
    {
        $due = new \DateTimeImmutable($dueAt);

        return InvoiceFactory::createOne([
            'company' => $this->company(),
            'client' => ClientFactory::createOne(['company' => $this->company()]),
            'amountHtCents' => 100000,
            'amountTtcCents' => 120000,
            'status' => $status,
            'issuedAt' => $due->modify('-30 days'),
            'dueAt' => $due,
        ]);
    }

    /**
     * Enregistre un paiement par l'API et renvoie son IRI.
     */
    private function pay(Client $client, Invoice $invoice, int $amountCents): string
    {
        $response = $client->request('POST', '/api/payments', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'invoice' => '/api/invoices/'.$invoice->getId(),
                'amountCents' => $amountCents,
                'paidAt' => (new \DateTimeImmutable('today'))->format('Y-m-d'),
                'method' => 'transfer',
            ],
        ]);
        self::assertResponseStatusCodeSame(201);

        return $response->toArray()['@id'];
    }

    /**
     * Statut tel qu'il est en base, sans le cache de Doctrine.
     */
    private function statusOf(Invoice $invoice): ?string
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em->find(Invoice::class, $invoice->getId())?->getStatus();
    }
}
