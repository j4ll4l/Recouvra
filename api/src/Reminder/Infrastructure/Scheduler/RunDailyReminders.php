<?php

namespace App\Reminder\Infrastructure\Scheduler;

/**
 * Émis par le Scheduler chaque jour ouvré à 9 h. Pas de date dedans :
 * le handler prend la date du jour au moment où il s'exécute.
 */
final class RunDailyReminders
{
}
