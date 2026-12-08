<?php

namespace App\Reminder\Domain;

/**
 * Ce que le domaine a besoin de savoir d'une facture, sans dépendre de l'entité Doctrine.
 */
final readonly class InvoiceSnapshot
{
    /**
     * @param list<int> $sentStepIds étapes qui ont déjà une relance (préparée, envoyée…)     */
    public function __construct(
        public int $invoiceId,
        public string $status,
        public \DateTimeImmutable $dueAt,
        public int $remainingCents,
        public bool $clientHasEmail,
        public bool $remindersSuspended,
        public array $sentStepIds,
    ) {
    }
}
