<?php

declare(strict_types=1);

namespace App\Tests\Unit\Extraction;

use App\Extraction\ExtractedInvoice;
use App\Extraction\ExtractedInvoiceSanitizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class ExtractedInvoiceSanitizerTest extends TestCase
{
    private ExtractedInvoiceSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new ExtractedInvoiceSanitizer(
            Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator(),
        );
    }

    public function testValidInvoiceIsKept(): void
    {
        $invoice = $this->sanitizer->sanitize(ExtractedInvoice::fromArray($this->plomberieMartin()));

        $withoutConfidence = static fn (array $data): array => array_diff_key($data, ['confidence' => true]);
        self::assertSame($withoutConfidence($this->plomberieMartin()), $withoutConfidence($invoice->toArray()));
        self::assertSame(0.95, $invoice->confidence['amountTtcCents']);
    }

    public function testTtcBelowHtIsNulled(): void
    {
        $invoice = $this->sanitizer->sanitize(ExtractedInvoice::fromArray(['amountTtcCents' => 0] + $this->plomberieMartin()));

        self::assertNull($invoice->amountTtcCents);
        self::assertSame(337000, $invoice->amountHtCents);
        self::assertSame(0.0, $invoice->confidence['amountTtcCents']);
    }

    public function testDueDateBeforeIssueDateIsNulled(): void
    {
        $invoice = $this->sanitizer->sanitize(ExtractedInvoice::fromArray(['dueAt' => '2026-11-01'] + $this->plomberieMartin()));

        self::assertNull($invoice->dueAt);
    }

    public function testSiretWithWrongLuhnKeyIsNulled(): void
    {
        $invoice = $this->sanitizer->sanitize(ExtractedInvoice::fromArray(['clientSiret' => '908 765 431 00023'] + $this->plomberieMartin()));

        self::assertNull($invoice->clientSiret);
    }

    public function testValuesOfTheWrongTypeAreNeverConverted(): void
    {
        $invoice = ExtractedInvoice::fromArray([
            'amountHtCents' => '3370,00',
            'amountTtcCents' => 3707.5,
            'issuedAt' => '02/12/2026',
            'number' => '   ',
        ]);

        self::assertNull($invoice->amountHtCents);
        self::assertNull($invoice->amountTtcCents);
        self::assertNull($invoice->issuedAt);
        self::assertNull($invoice->number);
    }

    /**
     * @return array<string, mixed>
     */
    private function plomberieMartin(): array
    {
        return [
            'number' => 'F-2026-0150',
            'clientName' => 'BÂTI-RHÔNE CONSTRUCTION',
            'clientSiret' => '90876543100022',
            'amountHtCents' => 337000,
            'amountTtcCents' => 370700,
            'issuedAt' => '2026-12-02',
            'dueAt' => '2027-01-01',
            'confidence' => array_fill_keys(ExtractedInvoice::FIELDS, 0.95),
        ];
    }
}
