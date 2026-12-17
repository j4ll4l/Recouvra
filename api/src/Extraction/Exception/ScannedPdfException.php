<?php

declare(strict_types=1);

namespace App\Extraction\Exception;

/**
 * The PDF has no text layer (scanned image): it cannot be read without OCR.
 */
final class ScannedPdfException extends \RuntimeException
{
    public const string REASON = 'scanned_pdf';

    public function __construct()
    {
        parent::__construct('The PDF contains no readable text (scanned document?).');
    }
}
