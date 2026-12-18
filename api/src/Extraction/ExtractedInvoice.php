<?php

declare(strict_types=1);

namespace App\Extraction;

use App\Validator\Siret;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * What the AI read on an invoice. Every field may be null: "unknown" is better than "invented".
 */
final class ExtractedInvoice
{
    public const array FIELDS = ['number', 'clientName', 'clientSiret', 'amountHtCents', 'amountTtcCents', 'issuedAt', 'dueAt'];

    #[Assert\Length(max: 50)]
    public ?string $number = null;

    #[Assert\Length(max: 255)]
    public ?string $clientName = null;

    #[Siret]
    public ?string $clientSiret = null;

    #[Assert\PositiveOrZero]
    public ?int $amountHtCents = null;

    #[Assert\PositiveOrZero]
    #[Assert\GreaterThanOrEqual(propertyPath: 'amountHtCents', message: 'Le TTC ne peut pas être inférieur au HT.')]
    public ?int $amountTtcCents = null;

    public ?\DateTimeImmutable $issuedAt = null;

    #[Assert\GreaterThanOrEqual(propertyPath: 'issuedAt', message: 'L’échéance ne peut pas précéder l’émission.')]
    public ?\DateTimeImmutable $dueAt = null;

    /** @var array<string, float> confidence between 0 and 1, per field */
    public array $confidence = [];

    /**
     * Strict parsing: a value of the wrong type becomes null, it is never converted.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $invoice = new self();
        $invoice->number = self::string($data['number'] ?? null);
        $invoice->clientName = self::string($data['clientName'] ?? null);
        $siret = self::string($data['clientSiret'] ?? null);
        $invoice->clientSiret = null === $siret ? null : (string) preg_replace('/\D/', '', $siret);
        $invoice->amountHtCents = self::cents($data['amountHtCents'] ?? null);
        $invoice->amountTtcCents = self::cents($data['amountTtcCents'] ?? null);
        $invoice->issuedAt = self::date($data['issuedAt'] ?? null);
        $invoice->dueAt = self::date($data['dueAt'] ?? null);

        $confidence = \is_array($data['confidence'] ?? null) ? $data['confidence'] : [];
        foreach (self::FIELDS as $field) {
            $value = $confidence[$field] ?? null;
            $invoice->confidence[$field] = (\is_int($value) || \is_float($value)) ? max(0.0, min(1.0, (float) $value)) : 0.0;
        }

        return $invoice;
    }

    /**
     * @return array<string, mixed> stored in InvoiceExtraction::result
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'clientName' => $this->clientName,
            'clientSiret' => $this->clientSiret,
            'amountHtCents' => $this->amountHtCents,
            'amountTtcCents' => $this->amountTtcCents,
            'issuedAt' => $this->issuedAt?->format('Y-m-d'),
            'dueAt' => $this->dueAt?->format('Y-m-d'),
            'confidence' => $this->confidence,
        ];
    }

    private static function string(mixed $value): ?string
    {
        return \is_string($value) && '' !== trim($value) ? trim($value) : null;
    }

    private static function cents(mixed $value): ?int
    {
        return \is_int($value) ? $value : null;
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!\is_string($value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false !== $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
