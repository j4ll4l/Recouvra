<?php

namespace App\Reminder\Application\Message;

/**
 * « Envoie la relance n° X ». Ne contient que l'id : le handler relit tout en base,
 * pour décider avec l'état du moment (la facture a pu être payée depuis).
 */
final readonly class SendReminder
{
    public function __construct(public int $reminderId)
    {
    }
}
