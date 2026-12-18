<?php

declare(strict_types=1);

namespace App\Extraction;

use App\Extraction\Exception\ScannedPdfException;
use Smalot\PdfParser\Parser;

/**
 * Extracts the text layer of a PDF. Only this text is ever sent to the LLM (data minimisation).
 */
final readonly class PdfTextExtractor
{
    /** Below this many non-space characters, the PDF is considered scanned */
    private const int MIN_CHARACTERS = 30;

    /**
     * @throws ScannedPdfException
     */
    public function extract(string $pdfBytes): string
    {
        $text = (new Parser())->parseContent($pdfBytes)->getText();

        // Normalise whitespace: fewer tokens, same meaning
        $text = trim((string) preg_replace('/[ \t]+/u', ' ', $text));
        $text = (string) preg_replace('/\n{3,}/u', "\n\n", $text);

        if (mb_strlen((string) preg_replace('/\s+/u', '', $text)) < self::MIN_CHARACTERS) {
            throw new ScannedPdfException();
        }

        return $text;
    }
}
