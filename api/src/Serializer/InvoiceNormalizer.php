<?php

namespace App\Serializer;

use App\Entity\Invoice;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Ajoute availableTransitions au JSON d'une facture.
 */
final class InvoiceNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    private const ALREADY_CALLED = 'invoice_normalizer_already_called';

    public function __construct(private readonly WorkflowInterface $invoiceStateMachine)
    {
    }

    /**
     * @param Invoice $data
     *
     * @return array<string, mixed>|string|int|float|bool|\ArrayObject<array-key, mixed>|null
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        // Normalisation d'API Platform (groupes invoice:read)
        $context[self::ALREADY_CALLED] = true;
        $normalized = $this->normalizer->normalize($data, $format, $context);

        // On ajoute les actions que l'utilisateur peut faire
        if (is_array($normalized)) {
            $normalized['availableTransitions'] = $this->manualTransitions($data);
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    private function manualTransitions(Invoice $invoice): array
    {
        $metadata = $this->invoiceStateMachine->getMetadataStore();
        $names = [];

        foreach ($this->invoiceStateMachine->getEnabledTransitions($invoice) as $transition) {
            if ($metadata->getTransitionMetadata($transition)['manual'] ?? false) {
                $names[] = $transition->getName();
            }
        }

        return $names;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Invoice && !isset($context[self::ALREADY_CALLED]);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Invoice::class => false];
    }
}
