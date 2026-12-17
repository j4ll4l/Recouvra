<?php

namespace App\Tests\Api;

use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\UserFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class InvoicePdfTest extends AbstractApiTestCase
{
    private const string PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";

    public function testUploadedPdfIsDownloadedIdentical(): void
    {
        $invoice = $this->invoiceOf('marc@test.fr');
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', '/api/invoices/'.$invoice->getId().'/pdf', $this->upload(self::PDF, 'facture.pdf'));
        self::assertResponseIsSuccessful();

        $response = $client->request('GET', '/api/invoices/'.$invoice->getId().'/pdf');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/pdf');
        self::assertSame(hash('sha256', self::PDF), hash('sha256', $response->getContent()));

        $client->request('GET', '/api/invoices/'.$invoice->getId());
        self::assertJsonContains(['hasPdf' => true]);
    }

    public function testExeRenamedAsPdfIsRefused(): void
    {
        $invoice = $this->invoiceOf('marc@test.fr');
        $client = $this->loginAs('marc@test.fr');

        $exe = 'MZ'.str_repeat("\x90\x00", 200);
        $client->request('POST', '/api/invoices/'.$invoice->getId().'/pdf', $this->upload($exe, 'facture.pdf'));

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'file']]]);
    }

    public function testPdfOfAnotherCompanyIsNotFound(): void
    {
        $other = $this->invoiceOf('elec@test.fr');
        $this->invoiceOf('marc@test.fr');
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', '/api/invoices/'.$other->getId().'/pdf', $this->upload(self::PDF, 'facture.pdf'));
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/api/invoices/'.$other->getId().'/pdf');
        self::assertResponseStatusCodeSame(404);
    }

    public function testInvoiceWithoutPdfReturns404(): void
    {
        $invoice = $this->invoiceOf('marc@test.fr');
        $client = $this->loginAs('marc@test.fr');

        $client->request('GET', '/api/invoices/'.$invoice->getId().'/pdf');
        self::assertResponseStatusCodeSame(404);
    }

    private function invoiceOf(string $email): Invoice
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => $email, 'company' => $company]);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function upload(string $content, string $name): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($path, $content);

        return [
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => ['files' => ['file' => new UploadedFile($path, $name, null, null, true)]],
        ];
    }
}
