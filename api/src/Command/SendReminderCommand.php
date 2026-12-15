<?php

namespace App\Command;

use App\Reminder\Application\Message\SendReminder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:reminders:send',
    description: 'Met l’envoi d’une relance dans la file : le worker l’envoie',
)]
final class SendReminderCommand extends Command
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('id', InputArgument::REQUIRED, 'Id de la relance');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = (int) $input->getArgument('id');
        $this->bus->dispatch(new SendReminder($id));

        (new SymfonyStyle($input, $output))->success("Relance {$id} mise dans la file.");

        return Command::SUCCESS;
    }
}
