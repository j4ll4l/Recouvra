<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Client;
use App\Entity\Invoice;
use App\Entity\Payment;
use App\Entity\Reminder;
use App\Entity\ReminderScenario;
use App\Entity\ReminderStep;
use App\Entity\User;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final class CompanyExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    /**
     * Ressources filtrées par entreprise, et relation à suivre pour atteindre `company`
     * (null : la ressource a elle-même un champ company).
     */
    private const COMPANY_PATH = [
        Client::class => null,
        Invoice::class => null,
        ReminderScenario::class => null,
        Payment::class => 'invoice',
        ReminderStep::class => 'scenario',
        Reminder::class => 'invoice',
    ];

    public function __construct(private readonly Security $security)
    {
    }

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        $this->restrictToCompany($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        $this->restrictToCompany($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function restrictToCompany(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
    ): void {
        if (!array_key_exists($resourceClass, self::COMPANY_PATH)) {
            return;
        }

        $user = $this->security->getUser();

        // Si l'utilisateur n'est pas identifié on ne renvoie rien
        if (!$user instanceof User) {
            $queryBuilder->andWhere('1 = 0');

            return;
        }

        // L'entité qui porte le champ company : la ressource elle-même, ou son parent
        $ownerAlias = $queryBuilder->getRootAliases()[0];
        $parent = self::COMPANY_PATH[$resourceClass];
        if (null !== $parent) {
            $parentAlias = $queryNameGenerator->generateJoinAlias($parent);
            $queryBuilder->join(sprintf('%s.%s', $ownerAlias, $parent), $parentAlias);
            $ownerAlias = $parentAlias;
        }

        $param = $queryNameGenerator->generateParameterName('company');
        $queryBuilder
            ->andWhere(sprintf('%s.company = :%s', $ownerAlias, $param))
            ->setParameter($param, $user->getCompany());
    }
}
