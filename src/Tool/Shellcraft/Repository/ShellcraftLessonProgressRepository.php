<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Repository;

use App\Entity\User;
use App\Tool\Shellcraft\Entity\ShellcraftLessonProgress;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ShellcraftLessonProgress> */
class ShellcraftLessonProgressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShellcraftLessonProgress::class);
    }

    public function findOneFor(User $user, string $lessonId): ?ShellcraftLessonProgress
    {
        return $this->findOneBy(['user' => $user, 'lessonId' => $lessonId]);
    }

    /** @return array<string, ShellcraftLessonProgress> Lektion → Stand */
    public function findByLesson(User $user): array
    {
        $out = [];
        foreach ($this->findBy(['user' => $user]) as $progress) {
            $out[$progress->getLessonId()] = $progress;
        }

        return $out;
    }

    /** @return list<ShellcraftLessonProgress> Angefangene, nicht abgeschlossene Lektionen, zuletzt bearbeitete zuerst */
    public function findUnfinished(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user AND p.completedAt IS NULL AND p.currentStep > 0')
            ->orderBy('p.updatedAt', 'DESC')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }
}
