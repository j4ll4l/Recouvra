<?php

namespace App\EventListener;

use App\Entity\Reminder;
use Symfony\Component\Workflow\Attribute\AsCompletedListener;
use Symfony\Component\Workflow\Event\CompletedEvent;

final class ReminderValidatedListener
{
    #[AsCompletedListener(workflow: 'reminder', transition: 'validate')]
    public function onValidated(CompletedEvent $event): void
    {
        $reminder = $event->getSubject();
        \assert($reminder instanceof Reminder);

        $reminder->setValidatedAt(new \DateTimeImmutable());
    }
}
