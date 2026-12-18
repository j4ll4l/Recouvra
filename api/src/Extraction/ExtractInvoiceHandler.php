<?php

declare(strict_types=1);

namespace App\Extraction;

use App\AI\AiQuota;
use App\AI\Exception\AiQuotaExceededException;
use App\AI\Exception\LlmUnavailableException;
use App\Entity\InvoiceExtraction;
use App\Extraction\Exception\ExtractionFailedException;
use App\Extraction\Exception\ScannedPdfException;
use App\Extraction\Message\ExtractInvoice;
use App\Repository\InvoiceExtractionRepository;
use App\Storage\InvoicePdfStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Reads the PDF, checks the quota, asks the AI, and stores the result or the reason of the failure.
 * Failures are final (no retry): the user falls back to the manual form.
 */
#[AsMessageHandler]
final readonly class ExtractInvoiceHandler
{
    public function __construct(
        private InvoiceExtractionRepository $extractions,
        private InvoicePdfStorage $storage,
        private PdfTextExtractor $pdfText,
        private AiQuota $quota,
        private InvoiceExtractor $extractor,
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(ExtractInvoice $message): void
    {
        $extraction = $this->extractions->find($message->extractionId);
        if (null === $extraction || InvoiceExtraction::PENDING !== $extraction->getStatus()) {
            return; // already processed: the message was delivered twice
        }

        try {
            // Text first: a scanned PDF does not use the AI quota
            $text = $this->pdfText->extract($this->storage->readPath((string) $extraction->getPdfPath()));
            $this->quota->consume((string) $extraction->getCompany()?->getId());
            $invoice = $this->extractor->extract($text);

            $extraction->setResult($invoice->toArray())->setError(null)->setStatus(InvoiceExtraction::DONE);
        } catch (ScannedPdfException) {
            $this->fail($extraction, ScannedPdfException::REASON);
        } catch (AiQuotaExceededException) {
            $this->fail($extraction, 'quota_exceeded');
        } catch (LlmUnavailableException) {
            $this->fail($extraction, 'ai_unavailable');
        } catch (ExtractionFailedException $e) {
            $this->fail($extraction, $e->reason);
        }

        $this->em->flush();
    }

    private function fail(InvoiceExtraction $extraction, string $reason): void
    {
        $extraction->setResult(null)->setError($reason)->setStatus(InvoiceExtraction::FAILED);
    }
}
