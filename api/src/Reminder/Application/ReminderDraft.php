<?php

namespace App\Reminder\Application;

/**
 * Brouillon de relance proposé à l'utilisateur. Rien n'est envoyé.
 */
final readonly class ReminderDraft
{
    public function __construct(
        public string $subject,
        public string $body,
        /** true : l'IA n'a pas pu rédiger, c'est le modèle de l'étape */
        public bool $fallback,
    ) {
    }
}
