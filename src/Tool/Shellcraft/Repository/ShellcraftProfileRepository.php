<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Repository;

use App\Entity\User;
use App\Tool\Shellcraft\Entity\ShellcraftProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ShellcraftProfile> */
class ShellcraftProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShellcraftProfile::class);
    }

    public function findOneByUser(User $user): ?ShellcraftProfile
    {
        return $this->findOneBy(['user' => $user]);
    }

    /** @return list<ShellcraftProfile> Alle, die in der Rangliste erscheinen wollen, nach XP absteigend. */
    public function findForLeaderboard(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u')
            ->join('p.user', 'u')
            ->where('p.showOnLeaderboard = true')
            ->orderBy('p.xp', 'DESC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
