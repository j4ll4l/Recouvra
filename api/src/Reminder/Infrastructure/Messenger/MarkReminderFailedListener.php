<?php

namespace App\Reminder\Infrastructure\Messenger;

use App\Entity\Reminder;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Domain\ReminderStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Dernier essai raté : la relance passe en « failed » avec la raison, visible sur la fiche facture.
 * Les essais précédents ne changent rien, sinon le nouvel essai ne trouverait plus une relance « scheduled ».
 */
#[AsEventListener]
final class MarkReminderFailedListener
{
    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly WorkflowInterface $reminderStateMachine,
    ) {
    }

    public function __invoke(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if (!$message instanceof SendReminder || $event->willRetry()) {
            return;
        }

        $em = $this->doctrine->getManager();
        \assert($em instanceof EntityManagerInterface);
        // Fermé par l'exception sortie de wrapInTransaction dans le handler
        if (!$em->isOpen()) {
            $em = $this->doctrine->resetManager();
            \assert($em instanceof EntityManagerInterface);
        }

        $reminder = $em->find(Reminder::class, $message->reminderId);
        if (null === $reminder || ReminderStatus::Scheduled->value !== $reminder->getStatus()) {
            return;
        }

        $reminder->setFailureReason($this->reason($event->getThrowable()));
        $this->reminderStateMachine->apply($reminder, 'fail');
        $em->flush();
    }

    /** L'erreur d'origine (ex. « Connection could not be established… »), pas l'enveloppe de Messenger */
    private function reason(\Throwable $error): string
    {
        if ($error instanceof HandlerFailedException) {
            $error = $error->getWrappedExceptions()[array_key_first($error->getWrappedExceptions())] ?? $error;
        }

        return mb_substr($error->getMessage(), 0, 500);
    }
}
