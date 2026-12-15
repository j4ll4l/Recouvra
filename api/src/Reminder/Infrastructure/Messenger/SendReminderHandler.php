<?php

namespace App\Reminder\Infrastructure\Messenger;

use App\Entity\Reminder;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Application\Port\ReminderMailer;
use App\Reminder\Application\ReminderEmail;
use App\Reminder\Domain\ReminderStatus;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Workflow\WorkflowInterface;

#[AsMessageHandler]
final class SendReminderHandler
{
    /** Facture qui ne sera plus jamais relancée : la relance est annulée */
    private const CLOSED_INVOICE_STATUSES = ['paid', 'written_off'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReminderMailer $mailer,
        private readonly WorkflowInterface $reminderStateMachine,
        private readonly WorkflowInterface $invoiceStateMachine,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(SendReminder $message): void
    {
        $this->em->wrapInTransaction(function () use ($message): void {
            // Verrou sur la ligne : si deux workers traitent le même message,
            // le second attend la fin du premier, puis voit la relance déjà « sent »
            $reminder = $this->em->find(Reminder::class, $message->reminderId, LockMode::PESSIMISTIC_WRITE);

            // Déjà envoyée, annulée ou à valider : rien à faire
            if (null === $reminder || ReminderStatus::Scheduled->value !== $reminder->getStatus()) {
                return;
            }

            $invoice = $reminder->getInvoice();
            \assert(null !== $invoice);

            // Payée ou irrécouvrable depuis la préparation : la relance ne partira plus jamais
            if (in_array($invoice->getStatus(), self::CLOSED_INVOICE_STATUSES, true) || $invoice->getRemainingCents() <= 0) {
                $this->reminderStateMachine->apply($reminder, 'cancel');

                return;
            }

            // Suspendue ou en litige : on la garde programmée, elle partira à la reprise
            if (null !== $invoice->getRemindersSuspendedAt() || 'disputed' === $invoice->getStatus()) {
                return;
            }

            $clientEmail = $invoice->getClient()?->getEmail();
            if (null === $clientEmail || '' === $clientEmail) {
                return;
            }

            $company = $invoice->getCompany();
            \assert(null !== $company);

            // Lève une exception si l'envoi échoue : la transaction est annulée,
            // la relance reste « scheduled » et Messenger réessaie
            $this->mailer->send(new ReminderEmail(
                to: $clientEmail,
                companyName: (string) $company->getName(),
                companyEmail: $company->getEmail(),
                subject: (string) $reminder->getSubject(),
                body: (string) $reminder->getBody(),
            ));

            $reminder->setSentAt($this->clock->now());
            $this->reminderStateMachine->apply($reminder, 'send');

            // overdue → reminded (déjà reminded : la transition reste possible, rien ne change)
            if ($this->invoiceStateMachine->can($invoice, 'remind')) {
                $this->invoiceStateMachine->apply($invoice, 'remind');
            }
        });
    }
}
