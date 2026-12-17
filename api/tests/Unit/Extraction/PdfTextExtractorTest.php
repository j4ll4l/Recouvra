<?php

declare(strict_types=1);

namespace App\Tests\Unit\Extraction;

use App\Extraction\Exception\ScannedPdfException;
use App\Extraction\PdfTextExtractor;
use PHPUnit\Framework\TestCase;

final class PdfTextExtractorTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../../fixtures/invoices/';

    public function testExtractsTextOfATextPdf(): void
    {
        $text = (new PdfTextExtractor())->extract((string) file_get_contents(self::FIXTURES.'plomberie-martin-F-2026-0150.pdf'));

        self::assertStringContainsString('PLOMBERIE MARTIN', $text);
        self::assertStringContainsString('F-2026-0150', $text);
        self::assertStringContainsString('3 707,00', $text);
    }

    public function testScannedPdfIsRejected(): void
    {
        $this->expectException(ScannedPdfException::class);

        (new PdfTextExtractor())->extract((string) file_get_contents(self::FIXTURES.'scanned-no-text.pdf'));
    }
}
