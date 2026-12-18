<?php

namespace App\Tests\Integration\Extraction;

use App\AI\Exception\LlmUnavailableException;
use App\AI\FakeLlmClient;
use App\Entity\InvoiceExtraction;
use App\Extraction\ExtractInvoiceHandler;
use App\Extraction\Message\ExtractInvoice;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceExtractionFactory;
use App\Storage\InvoicePdfStorage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\File;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ExtractInvoiceHandlerTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private const string FIXTURES = __DIR__.'/../../fixtures/invoices/';

    public function testStoresTheExtractedFields(): void
    {
        $this->fakeLlm()->willReturn($this->answer());
        $extraction = $this->pendingExtraction('plomberie-martin-F-2026-0150.pdf');

        $this->handle($extraction);

        self::assertSame(InvoiceExtraction::DONE, $extraction->getStatus());
        self::assertSame(370700, $extraction->getResult()['amountTtcCents'] ?? null);
        self::assertNull($extraction->getError());
    }

    public function testScannedPdfFailsWithoutCallingTheAi(): void
    {
        $extraction = $this->pendingExtraction('scanned-no-text.pdf');

        $this->handle($extraction);

        self::assertSame(InvoiceExtraction::FAILED, $extraction->getStatus());
        self::assertSame('scanned_pdf', $extraction->getError());
        self::assertCount(0, $this->fakeLlm()->calls());
    }

    public function testAiOutageFailsWithAClearReason(): void
    {
        $this->fakeLlm()->willThrow(LlmUnavailableException::timeout('invoice_extraction.v1'));
        $extraction = $this->pendingExtraction('plomberie-martin-F-2026-0150.pdf');

        $this->handle($extraction);

        self::assertSame(InvoiceExtraction::FAILED, $extraction->getStatus());
        self::assertSame('ai_unavailable', $extraction->getError());
    }

    private function pendingExtraction(string $fixture): InvoiceExtraction
    {
        /** @var InvoicePdfStorage $storage */
        $storage = self::getContainer()->get(InvoicePdfStorage::class);

        return InvoiceExtractionFactory::createOne([
            'company' => CompanyFactory::createOne(),
            'pdfPath' => $storage->save(new File(self::FIXTURES.$fixture)),
            'status' => InvoiceExtraction::PENDING,
            'result' => null,
        ]);
    }

    private function handle(InvoiceExtraction $extraction): void
    {
        /** @var ExtractInvoiceHandler $handler */
        $handler = self::getContainer()->get(ExtractInvoiceHandler::class);
        $handler(new ExtractInvoice((int) $extraction->getId()));
    }

    private function fakeLlm(): FakeLlmClient
    {
        /** @var FakeLlmClient $llm */
        $llm = self::getContainer()->get(FakeLlmClient::class);

        return $llm;
    }

    private function answer(): string
    {
        return json_encode([
            'number' => 'F-2026-0150',
            'clientName' => 'BÂTI-RHÔNE CONSTRUCTION',
            'clientSiret' => '90876543100022',
            'amountHtCents' => 337000,
            'amountTtcCents' => 370700,
            'issuedAt' => '2026-12-02',
            'dueAt' => '2027-01-01',
            'confidence' => array_fill_keys(['number', 'clientName', 'clientSiret', 'amountHtCents', 'amountTtcCents', 'issuedAt', 'dueAt'], 0.9),
        ], \JSON_THROW_ON_ERROR);
    }
}
