<?php

namespace App\Reminder\Application\Port;

use App\Reminder\Domain\Scenario;

interface ScenarioReader
{
    public function findDefault(int $companyId): ?Scenario;
}
