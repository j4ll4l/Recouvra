<?php

namespace App\Reminder\Domain;

final class Days
{
    /**
     * Jours calendaires de $from à $to (négatif si $to est avant $from).
     */
    public static function between(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return (int) $from->setTime(0, 0)->diff($to->setTime(0, 0))->format('%r%a');
    }
}
