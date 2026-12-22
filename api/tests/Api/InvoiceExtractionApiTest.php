<?php

namespace App\Tests\Api;

use App\Entity\InvoiceExtraction;
use App\Extraction\Message\ExtractInvoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceExtractionFactory;
use App\Factory\InvoiceFactory;
use App\Factory\UserFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class InvoiceExtractionApiTest extends AbstractApiTestCase
{
    private const string FIXTURES = __DIR__.'/../fixtures/invoices/';

    public function testUploadReturns202AndQueuesTheExtraction(): void
    {
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => CompanyFactory::createOne()]);
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', '/api/invoice_extractions', $this->upload('plomberie-martin-F-2026-0150.pdf'));

        self::assertResponseStatusCodeSame(202);
        self::assertJsonContains(['status' => 'pending', 'result' => null]);

        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = array_map(static fn ($envelope) => $envelope->getMessage(), $transport->getSent());
        self::assertCount(1, array_filter($messages, static fn ($m) => $m instanceof ExtractInvoice));
    }

    public function testNonPdfIsRefused(): void
    {
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => CompanyFactory::createOne()]);
        $client = $this->loginAs('marc@test.fr');

        $path = (string) tempnam(sys_get_temp_dir(), 'exe');
        file_put_contents($path, 'MZ'.str_repeat("\x90\x00", 200));
        $client->request('POST', '/api/invoice_extractions', [
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => ['files' => ['file' => new UploadedFile($path, 'facture.pdf', null, null, true)]],
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testExtractionOfAnotherCompanyIsNotFound(): void
    {
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => CompanyFactory::createOne()]);
        $other = InvoiceExtractionFactory::createOne(['company' => CompanyFactory::createOne()]);
        $client = $this->loginAs('marc@test.fr');

        $client->request('GET', '/api/invoice_extractions/'.$other->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testShowsResultOfOwnExtraction(): void
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);
        $extraction = InvoiceExtractionFactory::createOne(['company' => $company, 'status' => InvoiceExtraction::DONE]);
        $client = $this->loginAs('marc@test.fr');

        $client->request('GET', '/api/invoice_extractions/'.$extraction->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['status' => 'done']);
    }

    public function testAttachLinksTheExtractionAndGivesThePdfToTheInvoice(): void
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);
        $extraction = InvoiceExtractionFactory::createOne(['company' => $company, 'pdfPath' => 'abc.pdf']);
        $invoice = InvoiceFactory::createOne(['company' => $company, 'client' => ClientFactory::createOne(['company' => $company])]);
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', '/api/invoice_extractions/'.$extraction->getId().'/attach', ['json' => ['invoice' => $invoice->getId()]]);

        self::assertResponseIsSuccessful();
        $client->request('GET', '/api/invoices/'.$invoice->getId());
        self::assertJsonContains(['hasPdf' => true]);
    }

    public function testCannotAttachToAnInvoiceOfAnotherCompany(): void
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);
        $extraction = InvoiceExtractionFactory::createOne(['company' => $company]);
        $other = CompanyFactory::createOne();
        $otherInvoice = InvoiceFactory::createOne(['company' => $other, 'client' => ClientFactory::createOne(['company' => $other])]);
        $client = $this->loginAs('marc@test.fr');

        $client->request('POST', '/api/invoice_extractions/'.$extraction->getId().'/attach', ['json' => ['invoice' => $otherInvoice->getId()]]);

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @return array<string, mixed>
     */
    private function upload(string $fixture): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'pdf');
        copy(self::FIXTURES.$fixture, $path);

        return [
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => ['files' => ['file' => new UploadedFile($path, $fixture, null, null, true)]],
        ];
    }
}
