<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ReminderPreview;
use App\Reminder\Application\ReminderRenderer;
use App\Reminder\Infrastructure\Doctrine\RemindableInvoiceMapper;

/**
 * @implements ProcessorInterface<ReminderPreview, ReminderPreview>
 */
final class ReminderPreviewProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly RemindableInvoiceMapper $mapper,
        private readonly ReminderRenderer $renderer,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ReminderPreview
    {
        \assert(null !== $data->invoice); // Assert\NotNull, validé avant le processor

        $text = $this->renderer->render(
            $this->mapper->toRemindable($data->invoice),
            $data->subject,
            $data->body,
            new \DateTimeImmutable('today'),
        );

        $preview = new ReminderPreview();
        $preview->subject = $text['subject'];
        $preview->body = $text['body'];

        return $preview;
    }
}
