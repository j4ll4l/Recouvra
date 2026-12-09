<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Invoice;
use App\Entity\Reminder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Applique la transition indiquée dans extraProperties['transition'] de l'opération,
 * avec la state machine de la ressource (facture ou relance).
 *
 * @implements ProcessorInterface<Invoice|Reminder|null, Invoice|Reminder>
 */
final class WorkflowTransitionProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Invoice|Reminder, Invoice|Reminder> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly WorkflowInterface $invoiceStateMachine,
        private readonly WorkflowInterface $reminderStateMachine,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Invoice|Reminder
    {
        // Sur un Post, API Platform passe null si la ressource est introuvable
        // (ou appartient à une autre entreprise : CompanyExtension la cache)
        if (null === $data) {
            throw new NotFoundHttpException('Ressource introuvable.');
        }

        $workflow = $data instanceof Invoice ? $this->invoiceStateMachine : $this->reminderStateMachine;
        $transition = $operation->getExtraProperties()['transition'];

        if (!$workflow->can($data, $transition)) {
            throw new UnprocessableEntityHttpException(sprintf('Action « %s » impossible : le statut est « %s ».', $transition, $data->getStatus()));
        }

        $workflow->apply($data, $transition);

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
