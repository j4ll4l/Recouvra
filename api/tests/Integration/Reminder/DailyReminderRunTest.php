<?php

namespace App\Tests\Integration\Reminder;

use App\Entity\Invoice;
use App\Entity\Reminder;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Infrastructure\DailyReminderRun;
use App\Schedule;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * F-2026-0003 (2 400 €), échue le 6 décembre 2026 et encore « issued ». Tournée du 10 décembre (J+4).
 */
final class DailyReminderRunTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    public function testRunMarksOverduePreparesTheReminderAndQueuesIt(): void
    {
        $invoice = $this->issuedInvoiceDueOn6December();

        $report = $this->dailyRun()->run(new \DateTimeImmutable('2026-12-10'));

        self::assertSame(['F-2026-0003'], $report->overdueInvoices);
        self::assertSame('overdue', $this->reload($invoice)->getStatus());

        $reminders = $this->remindersOf($invoice);
        self::assertCount(1, $reminders);
        self::assertSame('scheduled', $reminders[0]->getStatus());
        self::assertSame(3, $reminders[0]->getStep()?->getDelayDays());

        $queued = $this->asyncTransport()->getSent();
        self::assertCount(1, $queued);
        $message = $queued[0]->getMessage();
        self::assertInstanceOf(SendReminder::class, $message);
        self::assertSame($reminders[0]->getId(), $message->reminderId);
    }

    public function testDryRunReportsTheSameButSavesAndQueuesNothing(): void
    {
        $invoice = $this->issuedInvoiceDueOn6December();

        $report = $this->dailyRun()->run(new \DateTimeImmutable('2026-12-10'), dryRun: true);

        // Le rapport montre ce qui se passerait…
        self::assertSame(['F-2026-0003'], $report->overdueInvoices);
        self::assertCount(1, $report->scheduledIds);
        // … mais rien n'est enregistré ni mis dans la file
        self::assertSame('issued', $this->reload($invoice)->getStatus());
        self::assertCount(0, $this->remindersOf($invoice));
        self::assertCount(0, $this->asyncTransport()->getSent());
    }

    public function testScheduleRunsOnWeekdaysAt9InParis(): void
    {
        $schedule = self::getContainer()->get(Schedule::class)->getSchedule();
        $messages = $schedule->getRecurringMessages();
        self::assertCount(1, $messages);
        $trigger = $messages[0]->getTrigger();

        // Vendredi 11/12 à 18 h → lundi 14/12 à 9 h (pas de tournée le week-end)
        $next = $trigger->getNextRunDate(new \DateTimeImmutable('2026-12-11 18:00', new \DateTimeZone('Europe/Paris')));
        self::assertNotNull($next);
        self::assertSame('2026-12-14 09:00', $next->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d H:i'));
    }

    private function issuedInvoiceDueOn6December(): Invoice
    {
        $company = CompanyFactory::createOne();
        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->formalNotice()->create(['scenario' => $scenario]);

        return InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'number' => 'F-2026-0003',
            'status' => 'issued',
            'amountHtCents' => 200000,
            'amountTtcCents' => 240000,
            'issuedAt' => new \DateTimeImmutable('2026-11-06'),
            'dueAt' => new \DateTimeImmutable('2026-12-06'),
        ]);
    }

    private function dailyRun(): DailyReminderRun
    {
        return self::getContainer()->get(DailyReminderRun::class);
    }

    private function asyncTransport(): InMemoryTransport
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return $transport;
    }

    /** Relit depuis la base : après un dry-run, l'objet en mémoire garde le statut modifié */
    private function reload(Invoice $invoice): Invoice
    {
        $this->em()->clear();
        $fresh = $this->em()->find(Invoice::class, $invoice->getId());
        self::assertNotNull($fresh);

        return $fresh;
    }

    /** @return list<Reminder> */
    private function remindersOf(Invoice $invoice): array
    {
        return array_values($this->em()->getRepository(Reminder::class)->findBy(['invoice' => $invoice->getId()]));
    }

    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
