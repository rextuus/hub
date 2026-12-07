<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Repository;

use App\Entity\User;
use App\Tool\Shellcraft\Entity\ShellcraftAttempt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ShellcraftAttempt> */
class ShellcraftAttemptRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShellcraftAttempt::class);
    }

    public function countCorrectSince(User $user, \DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user AND a.correct = true AND a.createdAt >= :since')
            ->setParameter('user', $user)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @param list<string> $lessonIds Antworten (richtig oder falsch) seit $since in diesen Lektionen */
    public function countSinceInLessons(User $user, \DateTimeImmutable $since, array $lessonIds): int
    {
        if ([] === $lessonIds) {
            return 0;
        }

        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user AND a.createdAt >= :since AND a.lessonId IN (:lessons)')
            ->setParameter('user', $user)
            ->setParameter('since', $since)
            ->setParameter('lessons', $lessonIds)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return array<int, int> User-ID → XP seit $since (nur wer Punkte hat), absteigend */
    public function xpByUserSince(\DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.user) AS uid, SUM(a.xp) AS xp')
            ->where('a.createdAt >= :since')
            ->groupBy('a.user')
            ->having('SUM(a.xp) > 0')
            ->orderBy('xp', 'DESC')
            ->setParameter('since', $since)
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['uid']] = (int) $row['xp'];
        }

        return $out;
    }

    /** @return list<\DateTimeImmutable> Zeitpunkte der richtigen Antworten seit $since (für Heatmap und Abzeichen) */
    public function correctTimesSince(User $user, \DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a.createdAt')
            ->where('a.user = :user AND a.correct = true AND a.createdAt >= :since')
            ->setParameter('user', $user)
            ->setParameter('since', $since)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $r): \DateTimeImmutable => $r['createdAt'], $rows);
    }

    /** @return array<string, array{total: int, correct: int}> je Lektion */
    public function totalsByLesson(User $user): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a.lessonId, COUNT(a.id) AS total, SUM(CASE WHEN a.correct = true THEN 1 ELSE 0 END) AS correct')
            ->where('a.user = :user')
            ->groupBy('a.lessonId')
            ->setParameter('user', $user)
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[$row['lessonId']] = ['total' => (int) $row['total'], 'correct' => (int) $row['correct']];
        }

        return $out;
    }

    /** @return array<string, int> Aufgabe → Zahl der Fehlversuche (inkl. „Lösung zeigen“), die häufigsten zuerst */
    public function mostMissed(User $user, int $limit): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a.exerciseId, COUNT(a.id) AS misses')
            ->where('a.user = :user AND (a.correct = false OR a.revealed = true)')
            ->groupBy('a.exerciseId')
            ->orderBy('misses', 'DESC')
            ->setMaxResults($limit)
            ->setParameter('user', $user)
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[$row['exerciseId']] = (int) $row['misses'];
        }

        return $out;
    }

    public function countCorrectContaining(User $user, string $needle): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user AND a.correct = true AND a.revealed = false AND a.answer LIKE :needle')
            ->setParameter('user', $user)
            ->setParameter('needle', '%'.addcslashes($needle, '%_\\').'%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForUser(User $user): int
    {
        return $this->count(['user' => $user]);
    }
}
