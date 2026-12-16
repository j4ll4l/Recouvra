<?php

namespace App\Reminder\Infrastructure;

use App\Reminder\Application\PreparationReport;

/**
 * Ce qu'a fait la tournée : affiché par app:reminders:run et écrit dans les logs du worker.
 */
final class DailyRunReport
{
    /** @var list<string> numéros des factures passées en retard */
    public array $overdueInvoices = [];

    /** @var array<string, PreparationReport> nom de l'entreprise → relances préparées */
    public array $preparations = [];

    /** @var list<int> relances mises (ou à mettre) dans la file d'envoi */
    public array $scheduledIds = [];
}
