<?php

namespace Oro\Bundle\OAuth2ServerBundle\Security\Authentication\Provider;

use Doctrine\Persistence\ManagerRegistry;
use League\OAuth2\Server\AuthorizationValidators\AuthorizationValidatorInterface;
use Oro\Bundle\CustomerBundle\Security\AnonymousCustomerUserRolesProvider;
use Oro\Bundle\CustomerBundle\Security\Token\AnonymousCustomerUserToken;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Entity\Manager\ClientManager;
use Oro\Bundle\OAuth2ServerBundle\Security\ClientOwnerScopeValidator;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use Oro\Bundle\UserBundle\Entity\AbstractUser;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * The authentication provider that returns AnonymousCustomerUserToken
 * if an user object is not an instance of AbstractUser class.
 */
class VisitorOAuth2Provider extends OAuth2Provider
{
    private AnonymousCustomerUserRolesProvider $rolesProvider;

    private ?ClientOwnerScopeValidator $clientOwnerScopeValidator = null;

    public function __construct(
        UserProviderInterface $userProvider,
        string $providerKey,
        AuthorizationValidatorInterface $authorizationValidator,
        ManagerRegistry $doctrine,
        UserCheckerInterface $userChecker,
        ClientManager $clientManager,
        AnonymousCustomerUserRolesProvider $rolesProvider
    ) {
        parent::__construct(
            $userProvider,
            $providerKey,
            $authorizationValidator,
            $doctrine,
            $userChecker,
            $clientManager
        );
        $this->rolesProvider = $rolesProvider;
    }

    public function setClientOwnerScopeValidator(ClientOwnerScopeValidator $clientOwnerScopeValidator): void
    {
        $this->clientOwnerScopeValidator = $clientOwnerScopeValidator;
    }

    protected function getUser(Client $client, ServerRequestInterface $request): object
    {
        if ($client->isFrontend()) {
            if (null === $this->clientOwnerScopeValidator) {
                throw new \LogicException(
                    'The client owner scope validator must be configured for frontend OAuth applications.'
                );
            }
            if (!$this->clientOwnerScopeValidator->isValid($client, $request->getAttribute('oauth_user_id'))) {
                throw new AuthenticationException('The user is outside of the OAuth application owner scope.');
            }
        }

        return parent::getUser($client, $request);
    }

    /**
     * {@inheritdoc}
     */
    protected function validateUserAndGetToken(object $user, Organization $organization): TokenInterface
    {
        if ($user instanceof AbstractUser) {
            return parent::validateUserAndGetToken($user, $organization);
        }

        return new AnonymousCustomerUserToken(
            'Anonymous Customer User',
            $this->rolesProvider->getRoles(),
            $user,
            $organization
        );
    }
}
