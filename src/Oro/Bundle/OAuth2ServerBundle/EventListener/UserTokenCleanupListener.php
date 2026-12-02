<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\EventListener;

use Doctrine\ORM\Event\PreUpdateEventArgs;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\OAuth2ServerBundle\Entity\Cleaner\UserTokenCleaner;
use Oro\Bundle\UserBundle\Entity\AbstractUser;

/**
 * Cleans up OAuth 2.0 tokens when a user's credentials are changed or the user is removed.
 */
class UserTokenCleanupListener
{
    public function __construct(
        private readonly UserTokenCleaner $userTokenCleaner
    ) {
    }

    public function preUpdate(AbstractUser $user, PreUpdateEventArgs $eventArgs): void
    {
        if (
            !$eventArgs->hasChangedField('password')
            && !$eventArgs->hasChangedField('username')
        ) {
            return;
        }

        $userIdentifier = $eventArgs->hasChangedField('username')
            ? $eventArgs->getOldValue('username')
            : $user->getUserIdentifier();

        $this->cleanUp($user, $userIdentifier);
    }

    public function postRemove(AbstractUser $user): void
    {
        $this->cleanUp($user, $user->getUserIdentifier());
    }

    private function cleanUp(AbstractUser $user, string $userIdentifier): void
    {
        $frontend = $user instanceof CustomerUser;
        if ($frontend && $user->isGuest()) {
            return;
        }

        $this->userTokenCleaner->cleanUp(
            $userIdentifier,
            $frontend,
            $frontend ? $user->getOrganization()?->getId() : null
        );
    }
}
