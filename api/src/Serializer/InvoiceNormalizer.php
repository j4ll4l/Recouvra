<?php

namespace App\Serializer;

use ApiPlatform\Metadata\CollectionOperationInterface;
use App\Entity\Invoice;
use App\Reminder\Application\Port\ScenarioReader;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Infrastructure\Doctrine\RemindableInvoiceMapper;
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

    public function __construct(private readonly WorkflowInterface $invoiceStateMachine, private readonly RemindableInvoiceMapper $mapper,
        private readonly ScenarioReader $scenarios,
        private readonly NextReminderPolicy $policy, )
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
        // Facture imbriquée dans une autre ressource (relance), numéro et client suffisent
        $rootClass = ($context['root_operation'] ?? null)?->getClass();
        if (null !== $rootClass && Invoice::class !== $rootClass) {
            return $normalized;
        }

        // On ajoute les actions que l'utilisateur peut faire
        if (is_array($normalized)) {
            $normalized['availableTransitions'] = $this->manualTransitions($data);

            // Seulement sur la fiche, dans une liste, ce serait 3 requêtes par facture
            // API Platform met ce drapeau quand il normalise les éléments d'une liste
            $isCollection = ($context['api_collection_sub_level'] ?? false)
            || ($context['root_operation'] ?? null) instanceof CollectionOperationInterface;
            if (!$isCollection) {
                $normalized['nextReminder'] = $this->nextReminder($data);
            }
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

    /**
     * @return array{date: string, tone: string, delayDays: int}|null
     */
    private function nextReminder(Invoice $invoice): ?array
    {
        $scenario = $this->scenarios->findDefault((int) $invoice->getCompany()?->getId());
        if (null === $scenario) {
            return null;
        }

        $upcoming = $this->policy->upcoming(
            $this->mapper->toRemindable($invoice)->snapshot,
            $scenario,
            new \DateTimeImmutable('today'),
        );

        return null === $upcoming ? null : [
            'date' => $upcoming->date->format('Y-m-d'),
            'tone' => $upcoming->step->tone->value,
            'delayDays' => $upcoming->step->delayDays,
        ];
    }
}
