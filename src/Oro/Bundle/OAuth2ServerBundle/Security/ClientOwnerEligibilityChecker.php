<?php

namespace Oro\Bundle\OAuth2ServerBundle\Security;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\UserBundle\Entity\User;

/**
 * Checks whether an OAuth client owner meets the service account requirement.
 */
class ClientOwnerEligibilityChecker
{
    public function __construct(
        private readonly ManagerRegistry $doctrine
    ) {
    }

    public function isEligible(Client $client): bool
    {
        if (
            !\in_array(Client::CLIENT_CREDENTIALS, $client->getGrants() ?? [], true)
            || User::class !== $client->getOwnerEntityClass()
        ) {
            return true;
        }

        $owner = $this->doctrine
            ->getRepository(User::class)
            ->find($client->getOwnerEntityId());

        return $owner?->isServiceAccount() ?? false;
    }
}
