<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Repository;

use App\Entity\User;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ShellcraftCard> */
class ShellcraftCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShellcraftCard::class);
    }

    public function findOneFor(User $user, string $exerciseId): ?ShellcraftCard
    {
        return $this->findOneBy(['user' => $user, 'exerciseId' => $exerciseId]);
    }

    /** @return list<ShellcraftCard> Fällige Karten: niedrige Kästen und überfällige zuerst */
    public function findDue(User $user, \DateTimeImmutable $today, int $limit = 200): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.user = :user AND c.dueAt <= :today')
            ->orderBy('c.box', 'ASC')
            ->addOrderBy('c.dueAt', 'ASC')
            ->addOrderBy('c.id', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('user', $user)
            ->setParameter('today', $today, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }

    /** @return list<ShellcraftCard> */
    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user]);
    }
}
