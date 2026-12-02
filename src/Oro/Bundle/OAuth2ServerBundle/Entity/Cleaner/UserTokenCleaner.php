<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Entity\Cleaner;

use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\OAuth2ServerBundle\Entity\AccessToken;
use Oro\Bundle\OAuth2ServerBundle\Entity\AuthCode;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\League\AuthCodeGrantUserIdentifierUtil;
use Oro\Component\DoctrineUtils\ORM\LikeQueryHelperTrait;

/**
 * Removes OAuth 2.0 tokens and authorization codes issued to a specific user.
 */
class UserTokenCleaner
{
    use LikeQueryHelperTrait;

    public function __construct(
        private readonly ManagerRegistry $doctrine
    ) {
    }

    public function cleanUp(string $userIdentifier, bool $frontend, ?int $organizationId = null): void
    {
        $this->cleanUpAccessTokens($userIdentifier, $frontend, $organizationId);
        $this->cleanUpAuthCodes($userIdentifier, $frontend, $organizationId);
    }

    private function cleanUpAccessTokens(string $userIdentifier, bool $frontend, ?int $organizationId): void
    {
        $this->createDeleteQueryBuilder(AccessToken::class, $frontend, $organizationId)
            ->andWhere('e.userIdentifier = :userIdentifier')
            ->setParameter('userIdentifier', $userIdentifier)
            ->getQuery()
            ->execute();
    }

    private function cleanUpAuthCodes(string $userIdentifier, bool $frontend, ?int $organizationId): void
    {
        $qb = $this->createDeleteQueryBuilder(AuthCode::class, $frontend, $organizationId);

        $visitorIdentifier = AuthCodeGrantUserIdentifierUtil::encodeIdentifier(
            $this->makeLikeParam($userIdentifier, '%s'),
            '%'
        );

        $qb->andWhere(
            $qb->expr()->orX(
                'e.userIdentifier = :userIdentifier',
                "e.userIdentifier LIKE :visitorIdentifier ESCAPE '!'"
            )
        )
            ->setParameter('userIdentifier', $userIdentifier)
            ->setParameter('visitorIdentifier', $visitorIdentifier)
            ->getQuery()
            ->execute();
    }

    private function createDeleteQueryBuilder(string $entityClass, bool $frontend, ?int $organizationId): QueryBuilder
    {
        $em = $this->doctrine->getManagerForClass($entityClass);

        $clients = $em->createQueryBuilder()
            ->select('c.id')
            ->from(Client::class, 'c')
            ->where('c.frontend = :frontend');

        if ($frontend) {
            if (null === $organizationId) {
                $clients->andWhere('c.organization IS NULL');
            } else {
                $clients->andWhere('c.organization = :organizationId');
            }
        }

        $qb = $em->createQueryBuilder()
            ->delete($entityClass, 'e')
            ->where('e.client IN (' . $clients->getDQL() . ')')
            ->setParameter('frontend', $frontend);

        if ($frontend && null !== $organizationId) {
            $qb->setParameter('organizationId', $organizationId);
        }

        return $qb;
    }
}
