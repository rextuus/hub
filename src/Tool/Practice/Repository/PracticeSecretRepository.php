<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeSecret;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeSecret> */
class PracticeSecretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeSecret::class);
    }

    /** @return list<PracticeSecret> neueste zuerst */
    public function findRecent(int $limit = 30): array
    {
        return $this->findBy([], ['createdAt' => 'DESC'], $limit);
    }
}
