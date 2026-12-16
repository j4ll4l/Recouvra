<?php

namespace App\Command;

use App\Reminder\Infrastructure\DailyReminderRun;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:reminders:run',
    description: 'Tournée du jour : factures en retard, relances préparées, envoi',
)]
final class RunRemindersCommand extends Command
{
    public function __construct(
        private readonly DailyReminderRun $run,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('date', null, InputOption::VALUE_REQUIRED, 'Simuler un autre jour (AAAA-MM-JJ)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche ce qui partirait, sans rien enregistrer ni envoyer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $date = $input->getOption('date');
        $today = (null === $date ? $this->clock->now() : new \DateTimeImmutable((string) $date))->setTime(0, 0);
        $dryRun = (bool) $input->getOption('dry-run');

        $report = $this->run->run($today, $dryRun);

        $io->title(sprintf('Tournée du %s%s', $today->format('d/m/Y'), $dryRun ? ' (simulation)' : ''));

        $io->section('Factures passées en retard');
        [] === $report->overdueInvoices ? $io->text('Aucune.') : $io->listing($report->overdueInvoices);

        foreach ($report->preparations as $company => $preparation) {
            $io->section("Relances préparées : {$company}");
            if ([] === $preparation->planned) {
                $io->text('Aucune.');
            } else {
                $io->table(
                    ['Objet', 'Statut'],
                    array_map(fn ($p) => [$p->subject, $p->status->value], $preparation->planned),
                );
            }
            $io->text(sprintf('%d facture(s) ignorée(s).', count($preparation->skipped)));
        }

        $count = count($report->scheduledIds);
        $io->success($dryRun
            ? sprintf('%d relance(s) partiraient. Rien n’a été enregistré ni envoyé.', $count)
            : sprintf('%d relance(s) mise(s) dans la file d’envoi.', $count));

        return Command::SUCCESS;
    }
}
