<?php

namespace App\Tests\Api;

use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\UserFactory;

final class ReminderPreviewApiTest extends AbstractApiTestCase
{
    public function testRendersTemplateWithInvoice(): void
    {
        $invoice = $this->invoiceOfMarc();

        $this->preview($invoice, 'Facture {numero}', 'Bonjour {client}, la facture {numero} de {montant_du} reste impayée.');

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains([
            'subject' => 'Facture F-2026-0003',
            'body' => "Bonjour Bâtiment Rhône SAS, la facture F-2026-0003 de 2\u{00A0}400,00\u{00A0}€ reste impayée.",
        ]);
    }

    public function testUnknownVariableIsRejected(): void
    {
        $invoice = $this->invoiceOfMarc();

        $this->preview($invoice, 'Facture {numero}', 'Montant : {montant}');

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'body']]]);
    }

    public function testInvoiceOfAnotherCompanyIsRejected(): void
    {
        $this->invoiceOfMarc();
        $other = CompanyFactory::createOne();
        $otherInvoice = InvoiceFactory::createOne(['company' => $other, 'client' => ClientFactory::createOne(['company' => $other])]);

        $this->preview($otherInvoice, 'Facture {numero}', 'Texte');

        self::assertResponseStatusCodeSame(400);
    }

    private function invoiceOfMarc(): Invoice
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company, 'name' => 'Bâtiment Rhône SAS']),
            'number' => 'F-2026-0003',
            'status' => 'overdue',
            'amountHtCents' => 200000,
            'amountTtcCents' => 240000,
            'issuedAt' => new \DateTimeImmutable('2026-11-06'),
            'dueAt' => new \DateTimeImmutable('2026-12-06'),
        ]);
    }

    private function preview(Invoice $invoice, string $subject, string $body): void
    {
        $this->loginAs('marc@test.fr')->request('POST', '/api/reminder_previews', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => ['invoice' => '/api/invoices/'.$invoice->getId(), 'subject' => $subject, 'body' => $body],
        ]);
    }
}
