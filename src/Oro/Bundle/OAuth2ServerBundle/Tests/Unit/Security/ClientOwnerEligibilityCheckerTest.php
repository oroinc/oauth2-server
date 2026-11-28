<?php

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\Security;

use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectRepository;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Security\ClientOwnerEligibilityChecker;
use Oro\Bundle\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;

class ClientOwnerEligibilityCheckerTest extends TestCase
{
    /**
     * @dataProvider serviceAccountProvider
     */
    public function testClientCredentialsOwner(bool $isServiceAccount): void
    {
        $user = new User();
        $user->setServiceAccount($isServiceAccount);

        $repository = $this->createMock(ObjectRepository::class);
        $repository->expects(self::once())
            ->method('find')
            ->with(123)
            ->willReturn($user);

        $doctrine = $this->createMock(ManagerRegistry::class);
        $doctrine->expects(self::once())
            ->method('getRepository')
            ->with(User::class)
            ->willReturn($repository);

        $client = new Client();
        $client->setGrants([Client::CLIENT_CREDENTIALS]);
        $client->setOwnerEntity(User::class, 123);

        $checker = new ClientOwnerEligibilityChecker($doctrine);

        self::assertSame($isServiceAccount, $checker->isEligible($client));
    }

    public function serviceAccountProvider(): array
    {
        return [
            'service account' => [true],
            'regular user' => [false],
        ];
    }

    public function testOtherGrantIsNotRestricted(): void
    {
        $doctrine = $this->createMock(ManagerRegistry::class);
        $doctrine->expects(self::never())
            ->method('getRepository');

        $client = new Client();
        $client->setGrants(['authorization_code']);
        $client->setOwnerEntity(User::class, 123);

        $checker = new ClientOwnerEligibilityChecker($doctrine);

        self::assertTrue($checker->isEligible($client));
    }
}
