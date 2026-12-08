<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Invoice;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * @implements ProcessorInterface<Invoice, Invoice>
 */
final class InvoiceCreateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly CompanyProcessor $companyProcessor,
        private readonly WorkflowInterface $invoiceStateMachine,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Invoice
    {
        // Une facture saisie dans Recouvra a déjà été envoyée au client
        $this->invoiceStateMachine->apply($data, 'issue');

        // Échéance déjà passée : elle est en retard dès sa création
        if ($data->getDueAt() < new \DateTimeImmutable('today')) {
            $this->invoiceStateMachine->apply($data, 'become_overdue');
        }

        // Entreprise, validation et enregistrement : comme avant
        $invoice = $this->companyProcessor->process($data, $operation, $uriVariables, $context);
        \assert($invoice instanceof Invoice);

        return $invoice;
    }
}
