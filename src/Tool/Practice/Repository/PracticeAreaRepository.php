<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeArea;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeArea> */
class PracticeAreaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeArea::class);
    }

    /** @return array<string, PracticeArea> nach Schlüssel */
    public function findAllByKey(): array
    {
        $byKey = [];
        foreach ($this->findAll() as $area) {
            $byKey[$area->getKey()] = $area;
        }

        return $byKey;
    }
}
