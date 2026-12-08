<?php

namespace App\Reminder\Domain;

enum SkipReason: string
{
    case NotRemindable = 'not_remindable'; // statut autre que overdue ou reminded
    case NothingDue = 'nothing_due';       // aucune nouvelle étape à envoyer aujourd'hui
    case NoEmail = 'no_email';
    case Suspended = 'suspended';
    case NothingLeftToPay = 'nothing_left_to_pay';
}
