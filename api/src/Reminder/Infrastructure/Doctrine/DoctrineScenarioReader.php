<?php

namespace App\Reminder\Infrastructure\Doctrine;

use App\Entity\ReminderStep;
use App\Reminder\Application\Port\ScenarioReader;
use App\Reminder\Domain\Scenario;
use App\Reminder\Domain\SendMode;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;
use App\Repository\ReminderScenarioRepository;

final class DoctrineScenarioReader implements ScenarioReader
{
    public function __construct(private readonly ReminderScenarioRepository $scenarios)
    {
    }

    public function findDefault(int $companyId): ?Scenario
    {
        $scenario = $this->scenarios->findOneBy(['company' => $companyId, 'isDefault' => true]);
        if (null === $scenario) {
            return null;
        }

        $steps = array_map(
            static fn (ReminderStep $step): Step => new Step(
                id: (int) $step->getId(),
                delayDays: (int) $step->getDelayDays(),
                tone: Tone::from((string) $step->getTone()),
                sendMode: SendMode::from($step->getSendMode()),
                subject: (string) $step->getSubject(),
                body: (string) $step->getBody(),
            ),
            $scenario->getSteps()->toArray(),
        );

        return new Scenario(array_values($steps));
    }
}
