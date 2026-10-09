<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\DependencyInjection\Security\Factory;

use Oro\Bundle\OAuth2ServerBundle\DependencyInjection\Security\Factory\OAuth2Factory;
use Oro\Bundle\OAuth2ServerBundle\Security\Authentication\Provider\VisitorOAuth2Provider;
use Oro\Bundle\OAuth2ServerBundle\Security\VisitorUserProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class OAuth2FactoryTest extends TestCase
{
    private OAuth2Factory $factory;
    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $this->factory = new OAuth2Factory();
        $this->container = new ContainerBuilder();
    }

    public function testCreateForBackendFirewall(): void
    {
        [$providerId, $listenerId, $entryPointId] = $this->factory->create(
            $this->container,
            'api_secured',
            ['anonymous_customer_user' => false],
            'user_provider',
            'entry_point'
        );

        self::assertSame('oro_oauth2_server.security.authentication_provider.api_secured', $providerId);
        self::assertSame('oro_oauth2_server.security.firewall_listener.api_secured', $listenerId);
        self::assertSame('entry_point', $entryPointId);

        $provider = $this->container->getDefinition($providerId);
        self::assertNull($provider->getClass());
        self::assertEquals(new Reference('user_provider'), $provider->getArgument(0));
        self::assertSame([], $provider->getMethodCalls());
        self::assertFalse(
            $this->container->hasDefinition('oro_oauth2_server.security.visitor_user_provider.api_secured')
        );
    }

    public function testCreateForFrontendFirewall(): void
    {
        if (!class_exists('Oro\Bundle\CustomerBundle\OroCustomerBundle')) {
            self::markTestSkipped('Could be tested only with Customer bundle');
        }

        [$providerId] = $this->factory->create(
            $this->container,
            'frontend_api_secured',
            ['anonymous_customer_user' => true],
            'user_provider',
            null
        );

        $provider = $this->container->getDefinition($providerId);
        self::assertSame(VisitorOAuth2Provider::class, $provider->getClass());
        self::assertEquals(
            new Reference('oro_oauth2_server.security.visitor_user_provider.frontend_api_secured'),
            $provider->getArgument(0)
        );
        self::assertEquals(
            [
                [
                    'setClientOwnerScopeValidator',
                    [new Reference('oro_oauth2_server.security.client_owner_scope_validator')]
                ]
            ],
            $provider->getMethodCalls()
        );

        $visitorUserProvider = $this->container->getDefinition(
            'oro_oauth2_server.security.visitor_user_provider.frontend_api_secured'
        );
        self::assertSame(VisitorUserProvider::class, $visitorUserProvider->getClass());
        self::assertEquals(new Reference('user_provider'), $visitorUserProvider->getArgument(0));
        self::assertEquals(
            new Reference('oro_customer.customer_visitor_manager'),
            $visitorUserProvider->getArgument(1)
        );
    }
}
