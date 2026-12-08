<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Payment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * @implements ProcessorInterface<Payment, Payment>
 */
final class PaymentProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Payment, Payment> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly WorkflowInterface $invoiceStateMachine,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Payment
    {
        $invoice = $data->getInvoice();
        \assert(null !== $invoice); // garanti par Assert\NotNull, validé avant le processor

        // Le nouveau paiement doit compter dans le reste dû
        $invoice->addPayment($data);

        // Facture soldée → payée, si la transition est permise depuis son statut actuel
        if (0 === $invoice->getRemainingCents() && $this->invoiceStateMachine->can($invoice, 'pay')) {
            $this->invoiceStateMachine->apply($invoice, 'pay');
        }

        // Un seul flush : le paiement et le nouveau statut sont enregistrés ensemble
        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
