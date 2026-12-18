<?php

declare(strict_types=1);

namespace App\Extraction;

use App\AI\Exception\LlmUnavailableException;
use App\Extraction\Exception\ExtractionFailedException;

interface InvoiceExtractor
{
    /**
     * @throws LlmUnavailableException
     * @throws ExtractionFailedException
     */
    public function extract(string $pdfText): ExtractedInvoice;
}
