<?php

namespace App\Repository;

use App\Entity\Reminder;
use App\Reminder\Domain\ReminderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reminder>
 */
class ReminderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reminder::class);
    }

    /**
     * Relances prêtes à partir : celles du jour, les mises en demeure validées,
     * et celles restées programmées (facture suspendue, en litige ou échec réessayé).
     *
     * @return list<int>
     */
    public function findScheduledIds(): array
    {
        $ids = $this->createQueryBuilder('r')
            ->select('r.id')
            ->where('r.status = :status')
            ->setParameter('status', ReminderStatus::Scheduled->value)
            ->orderBy('r.id')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $ids);
    }

    //    /**
    //     * @return Reminder[] Returns an array of Reminder objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Reminder
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
