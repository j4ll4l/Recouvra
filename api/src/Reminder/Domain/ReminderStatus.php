<?php

namespace App\Reminder\Domain;

enum ReminderStatus: string
{
    /** Prête, partira au prochain envoi */
    case Scheduled = 'scheduled';
    /** Attend la validation de l'artisan (mise en demeure) */
    case AwaitingValidation = 'awaiting_validation';
    case Sent = 'sent';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
