<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ReminderStep;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<ReminderStep, null>
 */
final class ReminderStepRemoveProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<ReminderStep, null> $removeProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        // Une étape qui a déjà produit des relances fait partie de l'historique
        if (!$data->getReminders()->isEmpty()) {
            throw new UnprocessableEntityHttpException('Cette étape a déjà servi : modifiez-la plutôt que de la supprimer.');
        }

        $this->removeProcessor->process($data, $operation, $uriVariables, $context);

        return null;
    }
}
