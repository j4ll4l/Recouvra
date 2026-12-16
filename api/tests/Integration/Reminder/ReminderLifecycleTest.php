<?php

namespace App\Tests\Integration\Reminder;

use App\Entity\Invoice;
use App\Entity\Reminder;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\PaymentFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Application\Port\ReminderMailer;
use App\Reminder\Application\ReminderEmail;
use App\Reminder\Infrastructure\DailyReminderRun;
use App\Reminder\Infrastructure\Messenger\SendReminderHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Workflow\WorkflowInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * 45 jours simulés, une journée à la fois : tournée du jour (comme le Scheduler),
 * puis traitement de la file (comme le worker).
 *
 * F-2026-0042, 2 400 €, SCI Les Tilleuls, échéance le lundi 2 novembre 2026 (J).
 * Scénario : J+3 courtoise, J+15 ferme, J+30 mise en demeure après validation.
 */
final class ReminderLifecycleTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private const DUE_DATE = '2026-11-02';

    private MockClock $clock;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->clock = new MockClock(self::DUE_DATE.' 09:00:00', 'Europe/Paris');
        // Avant toute utilisation : le handler date sentAt avec cette horloge
        self::getContainer()->set('clock', $this->clock);
    }

    public function testRemindersFollowTheScenarioDayByDay(): void
    {
        $invoice = $this->overdueInvoice();

        $this->liveDays(0, 2);
        self::assertSame(0, $this->emailCount(), 'Rien avant J+3');

        $this->liveDay(3);
        self::assertSame(1, $this->emailCount());
        $email = self::getMailerMessages()[0];
        self::assertEmailHeaderSame($email, 'Subject', 'Rappel facture F-2026-0042');
        self::assertEmailAddressContains($email, 'To', 'compta@sci-tilleuls.fr');

        $this->liveDay(3); // une 2e tournée le même jour
        self::assertSame(1, $this->emailCount(), 'Rien de plus le même jour');

        $this->liveDays(4, 30);
        self::assertSame(2, $this->emailCount(), 'Ferme à J+15, la mise en demeure attend sa validation');
        self::assertSame('awaiting_validation', $this->reminderOfStep($invoice, 30)->getStatus());

        $this->applyToReminder($this->reminderOfStep($invoice, 30), 'validate');
        $this->liveDays(31, 45);

        self::assertSame(3, $this->emailCount());
        self::assertSame([3 => 3, 15 => 15, 31 => 30], $this->sentStepsByDay($invoice));
    }

    public function testFullPaymentStopsTheReminders(): void
    {
        $invoice = $this->overdueInvoice();

        $this->liveDays(0, 10);
        $this->payInFull($invoice, day: 10);
        $this->liveDays(11, 45);

        self::assertSame(1, $this->emailCount());
        self::assertSame([3 => 3], $this->sentStepsByDay($invoice));
    }

    public function testDisputeStopsTheRemindersAndResolvingItResumesThem(): void
    {
        $invoice = $this->overdueInvoice();

        $this->liveDays(0, 5);
        $this->applyToInvoice($invoice, 'dispute');
        $this->liveDays(6, 19);
        self::assertSame(1, $this->emailCount(), 'Aucune relance pendant le litige');

        $this->applyToInvoice($invoice, 'resolve_dispute');
        $this->liveDays(20, 29);

        self::assertSame([3 => 3, 20 => 15], $this->sentStepsByDay($invoice));
    }

    public function testSuspendedRemindersResumeWithTheMostAdvancedStep(): void
    {
        $invoice = $this->overdueInvoice();
        $this->setSuspended($invoice, true);

        $this->liveDays(0, 20);
        self::assertSame(0, $this->emailCount(), 'Aucune relance pendant la suspension');

        $this->setSuspended($invoice, false);
        $this->liveDays(21, 25);

        // J+21 : J+3 et J+15 sont dues, seule la plus avancée part (R3)
        self::assertSame([21 => 15], $this->sentStepsByDay($invoice));
    }

    public function testMailerFailureIsRetriedTheNextDay(): void
    {
        $mailer = new class implements ReminderMailer {
            public int $failuresLeft = 1;

            /** @var list<string> */
            public array $sentSubjects = [];

            public function send(ReminderEmail $email): void
            {
                if ($this->failuresLeft-- > 0) {
                    throw new \RuntimeException('Serveur SMTP en panne');
                }
                $this->sentSubjects[] = $email->subject;
            }
        };
        self::getContainer()->set(ReminderMailer::class, $mailer);
        $invoice = $this->overdueInvoice();

        $this->liveDays(0, 4);

        self::assertSame(['Rappel facture F-2026-0042'], $mailer->sentSubjects);
        self::assertSame([4 => 3], $this->sentStepsByDay($invoice));
    }

    // ---------- Une journée ----------

    private function liveDays(int $from, int $to): void
    {
        for ($n = $from; $n <= $to; ++$n) {
            $this->liveDay($n);
        }
    }

    /** J+n : tournée de 9 h, puis le worker traite la file */
    private function liveDay(int $n): void
    {
        $day = $this->day($n);
        $this->clock->modify($day->format('Y-m-d').' 09:00:00');

        $this->dailyRun()->run($day);

        $queue = $this->asyncTransport();
        foreach ($queue->getSent() as $envelope) {
            $message = $envelope->getMessage();
            \assert($message instanceof SendReminder);
            try {
                ($this->handler())($message);
            } catch (\Throwable) {
                // Comme Messenger : la relance reste « scheduled », la tournée suivante la renvoie.
                // L'exception a fermé l'EntityManager : on en reprend un neuf.
                self::getContainer()->get('doctrine')->resetManager();
            }
        }
        $queue->reset();
    }

    private function day(int $n): \DateTimeImmutable
    {
        return (new \DateTimeImmutable(self::DUE_DATE))->modify("+{$n} days");
    }

    // ---------- Actions de l'utilisateur ----------

    private function payInFull(Invoice $invoice, int $day): void
    {
        $fresh = $this->find($invoice);
        PaymentFactory::createOne([
            'invoice' => $fresh,
            'amountCents' => $fresh->getAmountTtcCents(),
            'method' => 'transfer',
            'paidAt' => $this->day($day),
        ]);
        $this->applyToInvoice($fresh, 'pay');
    }

    private function applyToInvoice(Invoice $invoice, string $transition): void
    {
        $workflow = self::getContainer()->get('state_machine.invoice');
        \assert($workflow instanceof WorkflowInterface);
        $workflow->apply($this->find($invoice), $transition);
        $this->em()->flush();
    }

    private function applyToReminder(Reminder $reminder, string $transition): void
    {
        $workflow = self::getContainer()->get('state_machine.reminder');
        \assert($workflow instanceof WorkflowInterface);
        $workflow->apply($reminder, $transition);
        $this->em()->flush();
    }

    private function setSuspended(Invoice $invoice, bool $suspended): void
    {
        $this->find($invoice)->setRemindersSuspendedAt($suspended ? $this->clock->now() : null);
        $this->em()->flush();
    }

    // ---------- Données et vérifications ----------

    private function overdueInvoice(): Invoice
    {
        $company = CompanyFactory::createOne(['name' => 'Plomberie Martin']);
        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->formalNotice()->create(['scenario' => $scenario]);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company, 'name' => 'SCI Les Tilleuls', 'email' => 'compta@sci-tilleuls.fr']),
            'number' => 'F-2026-0042',
            'status' => 'issued',
            'amountHtCents' => 200000,
            'amountTtcCents' => 240000,
            'issuedAt' => new \DateTimeImmutable('2026-10-03'),
            'dueAt' => new \DateTimeImmutable(self::DUE_DATE),
        ]);
    }

    /**
     * Relances envoyées : jour d'envoi (n de J+n) → délai de l'étape.
     * Ex. [3 => 3, 15 => 15] : courtoise envoyée à J+3, ferme à J+15.
     *
     * @return array<int, int>
     */
    private function sentStepsByDay(Invoice $invoice): array
    {
        $this->em()->clear();
        $due = new \DateTimeImmutable(self::DUE_DATE, new \DateTimeZone('Europe/Paris'));
        $sent = [];
        foreach ($this->em()->getRepository(Reminder::class)->findBy(['invoice' => $invoice->getId()]) as $reminder) {
            $sentAt = $reminder->getSentAt();
            if (null === $sentAt) {
                continue;
            }
            $sentDay = $sentAt->setTimezone(new \DateTimeZone('Europe/Paris'))->setTime(0, 0);
            $sent[(int) $due->diff($sentDay)->days] = (int) $reminder->getStep()?->getDelayDays();
        }
        ksort($sent);

        return $sent;
    }

    private function reminderOfStep(Invoice $invoice, int $delayDays): Reminder
    {
        foreach ($this->em()->getRepository(Reminder::class)->findBy(['invoice' => $invoice->getId()]) as $reminder) {
            if ($reminder->getStep()?->getDelayDays() === $delayDays) {
                return $reminder;
            }
        }
        self::fail("Aucune relance pour l'étape J+{$delayDays}");
    }

    private function emailCount(): int
    {
        return count(self::getMailerMessages());
    }

    private function find(Invoice $invoice): Invoice
    {
        $fresh = $this->em()->find(Invoice::class, $invoice->getId());
        self::assertNotNull($fresh);

        return $fresh;
    }

    private function dailyRun(): DailyReminderRun
    {
        return self::getContainer()->get(DailyReminderRun::class);
    }

    private function handler(): SendReminderHandler
    {
        return self::getContainer()->get(SendReminderHandler::class);
    }

    private function asyncTransport(): InMemoryTransport
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return $transport;
    }

    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
