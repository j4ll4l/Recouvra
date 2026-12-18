<?php

declare(strict_types=1);

namespace App\Command;

use App\Extraction\InvoiceExtractor;
use App\Extraction\PdfTextExtractor;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:ai:extract', description: 'Extract invoice fields from a PDF with the configured LLM (manual test)')]
final readonly class AiExtractInvoiceCommand
{
    public function __construct(
        private PdfTextExtractor $pdfText,
        private InvoiceExtractor $extractor,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Path to a PDF file')] string $path): int
    {
        $invoice = $this->extractor->extract($this->pdfText->extract((string) file_get_contents($path)));

        $rows = [];
        foreach ($invoice->toArray() as $field => $value) {
            if ('confidence' !== $field) {
                $rows[] = [$field, var_export($value, true), $invoice->confidence[$field] ?? '-'];
            }
        }
        $io->table(['Champ', 'Valeur', 'Confiance'], $rows);

        return Command::SUCCESS;
    }
}
