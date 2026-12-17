<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeItem> */
class PracticeItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeItem::class);
    }

    /** @return array<string, PracticeItem> alle (auch archivierte) nach Schlüssel */
    public function findAllByKey(): array
    {
        $byKey = [];
        foreach ($this->findAll() as $item) {
            $byKey[$item->getKey()] = $item;
        }

        return $byKey;
    }

    /**
     * Für die Liste und den Export: nach Bereich und Position sortiert, Verlauf gleich mitgeladen.
     *
     * @return list<PracticeItem>
     */
    public function findForBoard(bool $archived): array
    {
        return $this->createQueryBuilder('i')
            ->addSelect('a', 'e')
            ->join('i.area', 'a')
            ->leftJoin('i.entries', 'e')
            ->andWhere($archived ? 'i.archivedAt IS NOT NULL' : 'i.archivedAt IS NULL')
            ->orderBy('a.position', 'ASC')
            ->addOrderBy('i.position', 'ASC')
            ->addOrderBy('e.createdAt', 'ASC')
            ->addOrderBy('e.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
