<?php

namespace App\Command;

use App\Repository\InvoiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Workflow\WorkflowInterface;

#[AsCommand(
    name: 'app:invoices:mark-overdue',
    description: 'Passe en retard les factures émises dont l’échéance est passée',
)]
final class MarkOverdueInvoicesCommand extends Command
{
    public function __construct(
        private readonly InvoiceRepository $invoices,
        private readonly WorkflowInterface $invoiceStateMachine,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        // Permet de simuler un autre jour, pour tester et pour la démo
        $this->addOption('date', null, InputOption::VALUE_REQUIRED, 'Date du jour (AAAA-MM-JJ)', 'today');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $today = new \DateTimeImmutable((string) $input->getOption('date'));

        $count = 0;
        foreach ($this->invoices->findIssuedDueBefore($today) as $invoice) {
            $this->invoiceStateMachine->apply($invoice, 'become_overdue');
            ++$count;
        }

        // Un seul flush pour toutes les factures
        $this->em->flush();

        $io->success(sprintf('%d facture(s) passée(s) en retard.', $count));

        return Command::SUCCESS;
    }
}
