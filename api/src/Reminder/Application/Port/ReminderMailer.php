<?php

namespace App\Reminder\Application\Port;

use App\Reminder\Application\ReminderEmail;

interface ReminderMailer
{
    /**
     * Envoie tout de suite. Lève une exception si l'envoi échoue.
     */
    public function send(ReminderEmail $email): void;
}
