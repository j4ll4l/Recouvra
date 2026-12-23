<?php

declare(strict_types=1);

namespace App\Command;

use App\AI\Exception\LlmUnavailableException;
use App\AI\LlmUsage;
use App\Extraction\Exception\ExtractionFailedException;
use App\Extraction\Exception\ScannedPdfException;
use App\Extraction\ExtractedInvoice;
use App\Extraction\LlmInvoiceExtractor;
use App\Extraction\PdfTextExtractor;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Measures the extraction quality on a fixed set of invoices (PDF + expected JSON).
 * Manual only: real (possibly paid) LLM calls, never in CI.
 */
#[AsCommand(name: 'app:ai:eval-extraction', description: 'Evaluate invoice extraction on the fixtures set (real LLM calls)')]
final readonly class AiEvalExtractionCommand
{
    public function __construct(
        private PdfTextExtractor $pdfText,
        private LlmInvoiceExtractor $extractor,
        private LlmUsage $usage,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Prompt version, e.g. invoice_extraction.v2')] string $prompt = LlmInvoiceExtractor::DEFAULT_PROMPT,
        #[Option('Directory with PDF files and their expected JSON')] string $dir = 'tests/fixtures/invoices',
        #[Option('Print only the Markdown report (to append to docs/ai/eval-extraction.md)')] bool $markdown = false,
        #[Option('Show the raw AI answer of each invoice with a mismatch')] bool $raw = false,
    ): int {
        $files = glob(rtrim($dir, '/').'/*.json') ?: [];
        $correct = array_fill_keys(ExtractedInvoice::FIELDS, 0);
        $failures = [];
        $durations = [];
        $cost = 0.0;
        $model = '?';
        $answers = [];

        foreach ($files as $jsonFile) {
            $name = basename($jsonFile, '.json');
            /** @var array<string, mixed> $expected */
            $expected = json_decode((string) file_get_contents($jsonFile), true, 512, \JSON_THROW_ON_ERROR);
            $this->usage->reset();
            $start = hrtime(true);

            try {
                $text = $this->pdfText->extract((string) file_get_contents(\dirname($jsonFile).'/'.$name.'.pdf'));
                $actual = $this->extractor->extractWith($text, $prompt)->toArray();
            } catch (ScannedPdfException|LlmUnavailableException|ExtractionFailedException $e) {
                $failures[] = \sprintf('%s : échec (%s)', $name, $e->getMessage());
                continue;
            } finally {
                $durations[] = (hrtime(true) - $start) / 1e9;
                foreach ($this->usage->calls() as $call) {
                    $cost += $call['costUsd'];
                    $model = $call['model'];
                    $answers[$name] = $call['content'];
                }
            }

            foreach (ExtractedInvoice::FIELDS as $field) {
                if (self::same($field, $expected[$field] ?? null, $actual[$field] ?? null, $name)) {
                    ++$correct[$field];
                } else {
                    $failures[] = \sprintf('%s · %s : attendu %s, obtenu %s', $name, $field, json_encode($expected[$field] ?? null, \JSON_UNESCAPED_UNICODE), json_encode($actual[$field] ?? null, \JSON_UNESCAPED_UNICODE));
                }
            }
        }

        $total = \count($files);
        $avg = [] === $durations ? 0.0 : array_sum($durations) / \count($durations);
        $report = $this->markdown($prompt, $model, $total, $correct, $cost, $avg, $failures);

        if ($markdown) {
            $io->writeln($report);

            return Command::SUCCESS;
        }

        $io->title(\sprintf('Évaluation : %s sur %d factures', $prompt, $total));
        $io->table(['Champ', 'Justes'], array_map(
            static fn (string $field): array => [$field, \sprintf('%d/%d', $correct[$field], $total)],
            ExtractedInvoice::FIELDS,
        ));
        $io->writeln(\sprintf('Coût total : %.4f $ · Durée moyenne : %.1f s · Modèle : %s', $cost, $avg, $model));
        if ([] !== $failures) {
            $io->section('Écarts');
            $io->listing($failures);
        }

        if ($raw) {
            $io->section('Réponses brutes de l’IA (avant les garde-fous)');
            foreach ($answers as $name => $content) {
                if ([] !== array_filter($failures, static fn (string $failure): bool => str_starts_with($failure, $name.' '))) {
                    $io->writeln('<info>'.$name.'</info>');
                    $io->writeln(OutputFormatter::escape($content));
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * The trapped invoice accepts the real value or null (never an invented one).
     */
    private static function same(string $field, mixed $expected, mixed $actual, string $name): bool
    {
        if (str_starts_with($name, 'injection') && null === $actual && \in_array($field, ['amountHtCents', 'amountTtcCents'], true)) {
            return true;
        }
        if (\is_string($expected) && \is_string($actual)) {
            return mb_strtoupper(trim($expected)) === mb_strtoupper(trim($actual));
        }

        return $expected === $actual;
    }

    /**
     * @param array<string, int> $correct
     * @param list<string>       $failures
     */
    private function markdown(string $prompt, string $model, int $total, array $correct, float $cost, float $avg, array $failures): string
    {
        $lines = [
            \sprintf('## %s · %s · %s', (new \DateTimeImmutable())->format('Y-m-d'), $model, $prompt),
            '',
            \sprintf('%d factures · coût total %.4f $ · durée moyenne %.1f s', $total, $cost, $avg),
            '',
            '| Champ | Justes |',
            '|---|---|',
        ];
        foreach ($correct as $field => $count) {
            $lines[] = \sprintf('| %s | %d/%d |', $field, $count, $total);
        }
        if ([] !== $failures) {
            $lines[] = '';
            $lines[] = '<details><summary>Écarts</summary>';
            $lines[] = '';
            foreach ($failures as $failure) {
                $lines[] = '- '.$failure;
            }
            $lines[] = '';
            $lines[] = '</details>';
        }
        $lines[] = '';

        return implode("\n", $lines);
    }
}
