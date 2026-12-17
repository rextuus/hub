<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeEntry> */
class PracticeEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeEntry::class);
    }
}
