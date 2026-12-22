<?php

namespace App\Reminder\Application;

/**
 * La rédaction automatique a échoué (fournisseur en panne, réponse inutilisable…).
 */
final class ReminderDraftUnavailable extends \RuntimeException
{
}
