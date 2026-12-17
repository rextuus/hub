<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeBackup;
use App\Tool\Practice\Entity\PracticeBackupData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeBackup> */
class PracticeBackupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeBackup::class);
    }

    /** @return list<PracticeBackup> neueste zuerst */
    public function findNewestFirst(): array
    {
        return $this->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function findLatest(): ?PracticeBackup
    {
        return $this->findOneBy([], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function findData(PracticeBackup $backup): ?PracticeBackupData
    {
        return $this->getEntityManager()->getRepository(PracticeBackupData::class)->findOneBy(['backup' => $backup]);
    }
}
