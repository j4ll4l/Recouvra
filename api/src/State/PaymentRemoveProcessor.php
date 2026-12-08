<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Payment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<Payment, null>
 */
final class PaymentRemoveProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Payment, null> $removeProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        if ('paid' === $data->getInvoice()?->getStatus()) {
            throw new UnprocessableEntityHttpException('Impossible de supprimer un paiement d’une facture payée.');
        }

        $this->removeProcessor->process($data, $operation, $uriVariables, $context);

        return null;
    }
}
