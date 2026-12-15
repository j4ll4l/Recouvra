<?php

namespace App\Tests\Integration\Reminder;

use App\Entity\Reminder;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Application\Port\ReminderMailer;
use App\Reminder\Application\ReminderEmail;
use App\Reminder\Infrastructure\Messenger\SendReminderHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Relance J+15 de F-2026-0004 (2 400 €, SCI Les Tilleuls), envoyée par Plomberie Martin.
 */
final class SendReminderHandlerTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    public function testSendsTheEmailAndMarksReminderSentAndInvoiceReminded(): void
    {
        $reminder = $this->scheduledReminder();

        $this->handle($reminder);

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailHeaderSame($email, 'Subject', 'Facture F-2026-0004 impayée');
        self::assertEmailAddressContains($email, 'To', 'compta@sci-tilleuls.fr');
        self::assertEmailAddressContains($email, 'Reply-To', 'contact@plomberie-martin.fr');
        self::assertEmailTextBodyContains($email, 'La facture F-2026-0004 reste impayée.');

        $fresh = $this->reload($reminder);
        self::assertSame('sent', $fresh->getStatus());
        self::assertNotNull($fresh->getSentAt());
        self::assertSame('reminded', $fresh->getInvoice()?->getStatus());
    }

    public function testSameMessageHandledTwiceSendsOneEmail(): void
    {
        $reminder = $this->scheduledReminder();

        $this->handle($reminder);
        $this->handle($reminder);

        self::assertEmailCount(1);
    }

    public function testInvoicePaidBeforeSendingCancelsReminderWithoutEmail(): void
    {
        $reminder = $this->scheduledReminder(invoiceStatus: 'paid');

        $this->handle($reminder);

        self::assertEmailCount(0);
        self::assertSame('cancelled', $this->reload($reminder)->getStatus());
    }

    public function testSuspendedInvoiceKeepsReminderScheduledWithoutEmail(): void
    {
        $reminder = $this->scheduledReminder(suspended: true);

        $this->handle($reminder);

        self::assertEmailCount(0);
        self::assertSame('scheduled', $this->reload($reminder)->getStatus());
    }

    public function testLastFailedAttemptMarksReminderFailedWithTheReason(): void
    {
        $reminder = $this->scheduledReminder();
        self::getContainer()->set(ReminderMailer::class, new class implements ReminderMailer {
            public function send(ReminderEmail $email): void
            {
                throw new \RuntimeException('Serveur SMTP en panne');
            }
        });

        $error = null;
        try {
            $this->handle($reminder);
        } catch (\RuntimeException $e) {
            $error = $e;
        }
        self::assertNotNull($error);

        // Ce que fait le worker après le dernier essai : willRetry() vaut false par défaut
        $id = $reminder->getId();
        \assert(null !== $id);
        $envelope = new Envelope(new SendReminder($id), [new RedeliveryStamp(3)]);
        self::getContainer()->get(EventDispatcherInterface::class)
            ->dispatch(new WorkerMessageFailedEvent($envelope, 'async', $error));
        $fresh = $this->reload($reminder);
        self::assertSame('failed', $fresh->getStatus());
        self::assertSame('Serveur SMTP en panne', $fresh->getFailureReason());
    }

    private function scheduledReminder(string $invoiceStatus = 'overdue', bool $suspended = false): Reminder
    {
        $company = CompanyFactory::createOne(['name' => 'Plomberie Martin', 'email' => 'contact@plomberie-martin.fr']);
        $client = ClientFactory::createOne(['company' => $company, 'name' => 'SCI Les Tilleuls', 'email' => 'compta@sci-tilleuls.fr']);
        $invoice = InvoiceFactory::createOne([
            'company' => $company,
            'client' => $client,
            'number' => 'F-2026-0004',
            'status' => $invoiceStatus,
            'remindersSuspendedAt' => $suspended ? new \DateTimeImmutable('-1 day') : null,
        ]);
        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);

        return ReminderFactory::createOne([
            'invoice' => $invoice,
            'step' => ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]),
            'status' => 'scheduled',
            'sentAt' => null,
            'subject' => 'Facture F-2026-0004 impayée',
            'body' => "Bonjour,\n\nLa facture F-2026-0004 reste impayée.",
        ]);
    }

    private function handle(Reminder $reminder): void
    {
        $id = $reminder->getId();
        \assert(null !== $id);
        $handler = self::getContainer()->get(SendReminderHandler::class);
        $handler(new SendReminder($id));
    }

    /** Relit depuis la base, avec un EntityManager ouvert (le handler peut l'avoir fermé) */
    private function reload(Reminder $reminder): Reminder
    {
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);
        $em->clear();
        $fresh = $em->find(Reminder::class, $reminder->getId());
        self::assertNotNull($fresh);

        return $fresh;
    }
}
