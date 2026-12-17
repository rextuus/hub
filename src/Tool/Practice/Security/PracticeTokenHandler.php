<?php

declare(strict_types=1);

namespace App\Tool\Practice\Security;

use App\Tool\Practice\Entity\PracticeApiToken;
use App\Tool\Practice\Repository\PracticeApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Firewall practice_api (security.yaml): `Authorization: Bearer pt_…` → technischer Benutzer mit genau einer Rolle
 * je nach Bereich des Tokens (ROLE_PRACTICE_API bzw. ROLE_PRACTICE_BACKUP). Kein Konto aus der Benutzertabelle, also
 * kein Zugriff auf irgendetwas außer /api/practice.
 */
final readonly class PracticeTokenHandler implements AccessTokenHandlerInterface
{
    public const string ROLE = 'ROLE_PRACTICE_API';
    public const string ROLE_BACKUP = 'ROLE_PRACTICE_BACKUP';

    public function __construct(
        private PracticeApiTokenRepository $tokens,
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokens->findActiveByPlainToken($accessToken);
        if (null === $token) {
            throw new BadCredentialsException('Invalid token.');
        }
        $token->markUsed($this->clock->now());
        $this->em->flush();
        $identifier = 'practice-api-'.$token->getId();
        $role = PracticeApiToken::SCOPE_BACKUP === $token->getScope() ? self::ROLE_BACKUP : self::ROLE;

        return new UserBadge($identifier, static fn (string $id): InMemoryUser => new InMemoryUser($id, null, [$role]));
    }
}
