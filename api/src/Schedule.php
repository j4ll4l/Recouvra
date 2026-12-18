<?php

namespace App;

use App\Reminder\Infrastructure\Scheduler\RunDailyReminders;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule]
final class Schedule implements ScheduleProviderInterface
{
    private ?SymfonySchedule $schedule = null;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LockFactory $lockFactory,
    ) {
    }

    public function getSchedule(): SymfonySchedule
    {
        // Built once per worker: a second schedule would create a second lock that fights the first one
        return $this->schedule ??= (new SymfonySchedule())
        // Retient la date du dernier passage : un passage manqué (worker arrêté) est rattrapé au redémarrage
        ->stateful($this->cache)
        // Worker arrêté 3 jours : une seule tournée de rattrapage, pas trois
        ->processOnlyLastMissedRun(true)
        // Deux workers ne lancent jamais la tournée en même temps (verrou dans Redis)
        // 60 s : si un worker est tué sans rendre le verrou, le suivant le récupère au bout d'une minute
        ->lock($this->lockFactory->createLock('daily-reminders', 60))
        // Du lundi au vendredi à 9 h, heure de Paris (heure d'été comprise)
        ->add(RecurringMessage::cron('0 9 * * 1-5', new RunDailyReminders(), new \DateTimeZone('Europe/Paris')));
    }
}
