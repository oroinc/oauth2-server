<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Functional\Datagrid;

use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Tests\Functional\DataFixtures\LoadCustomerUserData;
use Oro\Bundle\OAuth2ServerBundle\Tests\Functional\DataFixtures\LoadClientCredentialsClient;
use Oro\Bundle\OAuth2ServerBundle\Tests\Functional\DataFixtures\LoadFrontendClientCredentialsClient;
use Oro\Bundle\TestFrameworkBundle\Test\WebTestCase;
use Oro\Bundle\TestFrameworkBundle\Tests\Functional\DataFixtures\LoadUser;
use Oro\Bundle\UserBundle\Entity\User;

class OAuthClientGridTest extends WebTestCase
{
    private const BACKEND_APPLICATION_NAME = 'test application';
    private const FRONTEND_APPLICATION_NAME = 'test front application';

    #[\Override]
    protected function setUp(): void
    {
        if (!class_exists('Oro\Bundle\CustomerBundle\OroCustomerBundle')) {
            self::markTestSkipped('can be tested only with CustomerBundle');
        }

        $this->initClient([], self::generateBasicAuthHeader());
        $this->loadFixtures([LoadClientCredentialsClient::class, LoadFrontendClientCredentialsClient::class]);
    }

    /**
     * @dataProvider gridDataProvider
     */
    public function testOwnersMatchApplications(string $gridName, mixed $frontend, bool $isFrontendGrid): void
    {
        $gridParameters = ['gridName' => $gridName];
        if (null !== $frontend) {
            $gridParameters[$gridName] = ['frontend' => $frontend];
        }
        $response = $this->client->requestGrid($gridParameters, [], true);
        $rows = self::getJsonResponseContent($response, 200)['data'];

        if ($isFrontendGrid) {
            /** @var CustomerUser $owner */
            $owner = $this->getReference(LoadCustomerUserData::EMAIL);
            $applicationName = self::FRONTEND_APPLICATION_NAME;
            $otherApplicationName = self::BACKEND_APPLICATION_NAME;
        } else {
            /** @var User $owner */
            $owner = $this->getReference(LoadUser::USER);
            $applicationName = self::BACKEND_APPLICATION_NAME;
            $otherApplicationName = self::FRONTEND_APPLICATION_NAME;
        }

        $rowsByName = array_column($rows, null, 'name');
        self::assertArrayHasKey($applicationName, $rowsByName);
        self::assertArrayNotHasKey($otherApplicationName, $rowsByName);
        self::assertStringContainsString($owner->getFullName(), $rowsByName[$applicationName]['owner']);
    }

    public static function gridDataProvider(): array
    {
        return [
            'backend grid'                       => ['oauth-client-backend-grid', null, false],
            'backend grid with "frontend=false"' => ['oauth-client-backend-grid', 'false', false],
            'backend grid with "frontend=1"'     => ['oauth-client-backend-grid', '1', false],
            'frontend grid'                      => ['oauth-client-frontend-grid', null, true],
            'frontend grid with "frontend=0"'    => ['oauth-client-frontend-grid', '0', true],
        ];
    }
}
