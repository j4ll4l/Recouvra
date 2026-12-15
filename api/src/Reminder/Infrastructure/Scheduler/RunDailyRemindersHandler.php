<?php

namespace App\Reminder\Infrastructure\Scheduler;

use App\Reminder\Infrastructure\DailyReminderRun;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class RunDailyRemindersHandler
{
    public function __construct(
        private readonly DailyReminderRun $run,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(RunDailyReminders $message): void
    {
        $today = $this->clock->now()->setTime(0, 0);
        $report = $this->run->run($today);

        $this->logger->info('Tournée des relances du {date} : {overdue} facture(s) en retard, {sent} relance(s) mise(s) dans la file.', [
            'date' => $today->format('d/m/Y'),
            'overdue' => count($report->overdueInvoices),
            'sent' => count($report->scheduledIds),
        ]);
    }
}
