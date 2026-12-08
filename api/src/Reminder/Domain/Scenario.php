<?php

namespace App\Reminder\Domain;

final readonly class Scenario
{
    /** @var list<Step> triées du plus petit délai au plus grand */
    public array $steps;

    /**
     * @param list<Step> $steps
     */
    public function __construct(array $steps)
    {
        usort($steps, static fn (Step $a, Step $b): int => $a->delayDays <=> $b->delayDays);
        $this->steps = $steps;
    }
}
