<?php

declare(strict_types=1);

namespace App\Extraction;

use App\AI\LlmClient;
use App\AI\LlmMessage;
use App\Extraction\Exception\ExtractionFailedException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class LlmInvoiceExtractor implements InvoiceExtractor
{
    public const string DEFAULT_PROMPT = 'invoice_extraction.v2';
    private const int MAX_TEXT_LENGTH = 12000;

    public function __construct(
        private LlmClient $llm,
        private ExtractedInvoiceSanitizer $sanitizer,
        #[Autowire('%kernel.project_dir%/src/Extraction/Prompt')]
        private string $promptDir,
    ) {
    }

    public function extract(string $pdfText): ExtractedInvoice
    {
        return $this->extractWith($pdfText, self::DEFAULT_PROMPT);
    }

    /**
     * Same extraction with another prompt version (evaluation, #169). Example: "invoice_extraction.v2".
     */
    public function extractWith(string $pdfText, string $promptVersion): ExtractedInvoice
    {
        if (!preg_match('/^[a-z_]+\.v\d+$/', $promptVersion)) {
            throw new \InvalidArgumentException('Invalid prompt version.');
        }
        $prompt = file_get_contents($this->promptDir.'/'.$promptVersion.'.md');
        if (false === $prompt || '' === trim($prompt)) {
            throw new \InvalidArgumentException(\sprintf('Prompt "%s" not found.', $promptVersion));
        }

        // A closing tag written inside the invoice must not end the data block early
        $text = str_ireplace(['<invoice_text>', '</invoice_text>'], '', mb_substr($pdfText, 0, self::MAX_TEXT_LENGTH));

        $response = $this->llm->complete($promptVersion, [
            LlmMessage::system($prompt),
            LlmMessage::user("<invoice_text>\n".$text."\n</invoice_text>"),
        ], self::schema());

        try {
            $invoice = ExtractedInvoice::fromArray($response->json());
        } catch (\JsonException $e) {
            throw ExtractionFailedException::invalidAiResponse($e);
        }

        $invoice = $this->sanitizer->sanitize($invoice);

        // Third guard: an amount that is not written in the PDF was invented
        $amounts = AmountsInText::find($pdfText);
        foreach (['amountHtCents', 'amountTtcCents'] as $field) {
            if (null !== $invoice->{$field} && !\in_array($invoice->{$field}, $amounts, true)) {
                $invoice->{$field} = null;
                $invoice->confidence[$field] = 0.0;
            }
        }

        return $invoice;
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $nullable = static fn (string $type): array => ['type' => [$type, 'null']];

        return [
            'type' => 'object',
            'properties' => [
                'number' => $nullable('string'),
                'clientName' => $nullable('string'),
                'clientSiret' => $nullable('string'),
                'amountHtCents' => $nullable('integer'),
                'amountTtcCents' => $nullable('integer'),
                'issuedAt' => $nullable('string'),
                'dueAt' => $nullable('string'),
                'confidence' => [
                    'type' => 'object',
                    'properties' => array_fill_keys(ExtractedInvoice::FIELDS, ['type' => 'number']),
                    'required' => ExtractedInvoice::FIELDS,
                    'additionalProperties' => false,
                ],
            ],
            'required' => [...ExtractedInvoice::FIELDS, 'confidence'],
            'additionalProperties' => false,
        ];
    }
}
