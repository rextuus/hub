<?php

declare(strict_types=1);

namespace App\Tool\Practice\Repository;

use App\Tool\Practice\Entity\PracticeApiToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PracticeApiToken> */
class PracticeApiTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PracticeApiToken::class);
    }

    public function findActiveByPlainToken(string $plainToken): ?PracticeApiToken
    {
        if (!str_starts_with($plainToken, PracticeApiToken::PREFIX)) {
            return null;
        }
        $token = $this->findOneBy(['tokenHash' => PracticeApiToken::hash($plainToken)]);

        return null === $token || $token->isRevoked() ? null : $token;
    }

    /** @return list<PracticeApiToken> */
    public function findActive(string $scope): array
    {
        return $this->findBy(['revokedAt' => null, 'scope' => $scope], ['createdAt' => 'ASC']);
    }
}
