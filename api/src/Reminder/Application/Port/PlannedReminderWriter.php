<?php

namespace App\Reminder\Application\Port;

use App\Reminder\Application\PlannedReminder;

interface PlannedReminderWriter
{
    public function save(PlannedReminder $reminder): void;
}
