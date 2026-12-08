<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Invoice;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Applique la transition indiquée dans extraProperties['transition'] de l'opération.
 *
 * @implements ProcessorInterface<Invoice|null, Invoice>
 */
final class InvoiceTransitionProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Invoice, Invoice> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly WorkflowInterface $invoiceStateMachine,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Invoice
    {
        // Sur un Post, API Platform passe null si la facture est introuvable
        if (!$data instanceof Invoice) {
            throw new NotFoundHttpException('Facture introuvable.');
        }

        $transition = $operation->getExtraProperties()['transition'];

        if (!$this->invoiceStateMachine->can($data, $transition)) {
            throw new UnprocessableEntityHttpException(sprintf('Action « %s » impossible : la facture est au statut « %s ».', $transition, $data->getStatus()));
        }

        $this->invoiceStateMachine->apply($data, $transition);

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
