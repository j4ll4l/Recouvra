<?php

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

/**
 * Règles d'architecture du module de relances, vérifiées par PHPStan.
 */
final class ReminderArchitecture
{
    public function testDomainDependsOnNothingElse(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Reminder\Domain'))
            ->canOnlyDependOn()
            ->classes(Selector::inNamespace('App\Reminder\Domain'))
            ->because('Le domaine des relances ne dépend ni de Symfony, ni de Doctrine, ni du reste de l’application.');
    }

    public function testApplicationDependsOnlyOnDomain(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Reminder\Application'))
            ->canOnlyDependOn()
            ->classes(
                Selector::inNamespace('App\Reminder\Application'),
                Selector::inNamespace('App\Reminder\Domain'),
            )
            ->because('La couche Application ne connaît que le domaine et ses propres ports.');
    }
}
