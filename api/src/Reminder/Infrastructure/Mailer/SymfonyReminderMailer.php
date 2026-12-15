<?php

namespace App\Reminder\Infrastructure\Mailer;

use App\Reminder\Application\Port\ReminderMailer;
use App\Reminder\Application\ReminderEmail;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;

final class SymfonyReminderMailer implements ReminderMailer
{
    public function __construct(
        // Le transport et pas MailerInterface : MailerInterface mettrait l'email dans la file
        // async, alors qu'ici on veut savoir tout de suite si l'envoi a échoué
        private readonly TransportInterface $transport,
    ) {
    }

    public function send(ReminderEmail $email): void
    {
        $message = (new TemplatedEmail())
            ->from(new Address('relances@recouvra.fr', $email->companyName.' via Recouvra'))
            ->to($email->to)
            ->subject($email->subject)
            ->htmlTemplate('emails/reminder.html.twig')
            ->textTemplate('emails/reminder.txt.twig')
            ->context(['body' => $email->body, 'companyName' => $email->companyName]);

        // Le client qui répond écrit à l'entreprise, pas à Recouvra
        if (null !== $email->companyEmail) {
            $message->replyTo(new Address($email->companyEmail, $email->companyName));
        }

        $this->transport->send($message);
    }
}
