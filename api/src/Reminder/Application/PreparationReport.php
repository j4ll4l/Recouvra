<?php

namespace App\Reminder\Application;

use App\Reminder\Domain\SkipReason;

/**
 * Ce que le cas d'usage a fait : utile pour les logs et pour --dry-run.
 */
final class PreparationReport
{
    /** @var list<PlannedReminder> */
    public array $planned = [];

    /** @var array<int, SkipReason> id de facture → raison */
    public array $skipped = [];
}
