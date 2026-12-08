<?php

namespace App\Reminder\Application;

use App\Reminder\Domain\ReminderStatus;

/**
 * Relance préparée, prête à être enregistrée.
 */
final readonly class PlannedReminder
{
    public function __construct(
        public int $invoiceId,
        public int $stepId,
        public string $subject,
        public string $body,
        public ReminderStatus $status,
    ) {
    }
}
