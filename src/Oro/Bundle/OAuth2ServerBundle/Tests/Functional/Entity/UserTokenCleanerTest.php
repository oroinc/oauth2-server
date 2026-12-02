<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Functional\Entity;

use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\OAuth2ServerBundle\Entity\AccessToken;
use Oro\Bundle\OAuth2ServerBundle\Entity\AuthCode;
use Oro\Bundle\OAuth2ServerBundle\Entity\Cleaner\UserTokenCleaner;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Entity\RefreshToken;
use Oro\Bundle\OAuth2ServerBundle\League\AuthCodeGrantUserIdentifierUtil;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use Oro\Bundle\TestFrameworkBundle\Test\WebTestCase;
use Oro\Bundle\TestFrameworkBundle\Tests\Functional\DataFixtures\LoadUser;
use Oro\Bundle\UserBundle\Entity\User;

/**
 * @dbIsolationPerTest
 */
class UserTokenCleanerTest extends WebTestCase
{
    private EntityManagerInterface $em;
    private UserTokenCleaner $cleaner;

    #[\Override]
    protected function setUp(): void
    {
        $this->initClient();
        $this->loadFixtures([LoadUser::class]);

        $doctrine = self::getContainer()->get('doctrine');

        $this->em = $doctrine->getManagerForClass(Client::class);
        $this->cleaner = new UserTokenCleaner($doctrine);
    }

    /**
     * @dataProvider cleanUpDataProvider
     */
    public function testCleanUp(bool $frontend, array $removedTokens): void
    {
        /** @var User $admin */
        $admin = $this->getReference(LoadUser::USER);
        $organization = $admin->getOrganization();

        $otherOrganization = new Organization();
        $otherOrganization->setName('OAuth Token Cleaner Organization');
        $otherOrganization->setEnabled(true);

        $this->em->persist($otherOrganization);

        $backendClient = $this->createOAuthClient('backend', false, $organization);
        $otherBackendClient = $this->createOAuthClient('other_backend', false, $otherOrganization);
        $frontendClient = $this->createOAuthClient('frontend', true, $organization);
        $otherFrontendClient = $this->createOAuthClient('other_frontend', true, $otherOrganization);

        $userIdentifier = 'test_user@example.com';

        $this->createTokens('backend_user', $backendClient, $userIdentifier);
        $this->createTokens('backend_user_other_org', $otherBackendClient, $userIdentifier);
        $this->createTokens('backend_other_user', $backendClient, 'other_user@example.com');
        $this->createTokens('frontend_user', $frontendClient, $userIdentifier);
        $this->createTokens('frontend_user_other_org', $otherFrontendClient, $userIdentifier);
        $this->createTokens('frontend_other_user', $frontendClient, 'other_user@example.com');
        $this->createTokens('frontend_similar_user', $frontendClient, 'testXuser@example.com');

        $this->em->flush();

        $this->cleaner->cleanUp($userIdentifier, $frontend, $frontend ? $organization->getId() : null);

        $tokenNames = [
            'backend_user',
            'backend_user_other_org',
            'backend_other_user',
            'frontend_user',
            'frontend_user_other_org',
            'frontend_other_user',
            'frontend_similar_user'
        ];

        foreach ($tokenNames as $tokenName) {
            $expectedCount = \in_array($tokenName, $removedTokens, true) ? 0 : 1;

            $this->assertTokensCount($tokenName, $expectedCount);
        }
    }

    public static function cleanUpDataProvider(): array
    {
        return [
            'backend user' => [
                false,
                ['backend_user', 'backend_user_other_org']
            ],
            'frontend user' => [
                true,
                ['frontend_user']
            ]
        ];
    }

    private function createOAuthClient(string $identifier, bool $frontend, Organization $organization): Client
    {
        $client = new Client();
        $client->setName($identifier);
        $client->setIdentifier('cleaner_' . $identifier);
        $client->setGrants([Client::AUTHORIZATION_CODE]);
        $client->setOrganization($organization);
        $client->setFrontend($frontend);
        $client->setActive(true);
        $client->setConfidential(false);
        $client->setSecret('test_secret', 'test_salt');

        $this->em->persist($client);

        return $client;
    }

    private function createTokens(string $identifier, Client $client, string $userIdentifier): void
    {
        $expiresAt = new \DateTime('+1 hour');

        $accessToken = new AccessToken($identifier . '_access', $expiresAt, [], $client, $userIdentifier);

        $refreshToken = new RefreshToken($identifier . '_refresh', $expiresAt, $accessToken);

        $authCode = new AuthCode($identifier . '_auth', $expiresAt, [], $client, $userIdentifier);

        $visitorAuthCode = new AuthCode(
            $identifier . '_visitor_auth',
            $expiresAt,
            [],
            $client,
            AuthCodeGrantUserIdentifierUtil::encodeIdentifier($userIdentifier, 'visitor_session_id')
        );

        $this->em->persist($accessToken);
        $this->em->persist($refreshToken);
        $this->em->persist($authCode);
        $this->em->persist($visitorAuthCode);
    }

    private function assertTokensCount(string $identifier, int $expectedCount): void
    {
        $tokens = [
            [$identifier . '_access', AccessToken::class],
            [$identifier . '_refresh', RefreshToken::class],
            [$identifier . '_auth', AuthCode::class],
            [$identifier . '_visitor_auth', AuthCode::class]
        ];

        foreach ($tokens as [$tokenIdentifier, $entityClass]) {
            self::assertSame(
                $expectedCount,
                $this->em->getRepository($entityClass)
                    ->count(['identifier' => $tokenIdentifier]),
                sprintf('Unexpected token count for "%s".', $tokenIdentifier)
            );
        }
    }
}
