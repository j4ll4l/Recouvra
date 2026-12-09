<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Invoice;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Suspend ou reprend les relances d'une facture, selon extraProperties['suspend'].
 *
 * @implements ProcessorInterface<Invoice|null, Invoice>
 */
final class InvoiceRemindersProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Invoice, Invoice> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Invoice
    {
        if (null === $data) {
            throw new NotFoundHttpException('Facture introuvable.');
        }

        if ($operation->getExtraProperties()['suspend']) {
            // Si suspendue, on garde la date d'origine (« suspendues depuis le 2 décembre »)
            if (null === $data->getRemindersSuspendedAt()) {
                $data->setRemindersSuspendedAt(new \DateTimeImmutable());
            }
        } else {
            $data->setRemindersSuspendedAt(null);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
