<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsCommand(
    name: 'app:email:test',
    description: 'Met un email de test dans la file : le worker Messenger l’envoie',
)]
final class SendTestEmailCommand extends Command
{
    public function __construct(private readonly MailerInterface $mailer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('to', InputArgument::REQUIRED, 'Adresse du destinataire');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $to = (string) $input->getArgument('to');

        // SendEmailMessage est routé vers « async » : l'email n'est pas envoyé ici,
        // il est déposé dans Redis et c'est le worker qui l'envoie
        $this->mailer->send((new Email())
            ->from('relances@recouvra.fr')
            ->to($to)
            ->subject('Test Recouvra')
            ->text('Si vous lisez cet email, le worker Messenger fonctionne.'));

        (new SymfonyStyle($input, $output))->success("Email mis dans la file pour {$to}.");

        return Command::SUCCESS;
    }
}
