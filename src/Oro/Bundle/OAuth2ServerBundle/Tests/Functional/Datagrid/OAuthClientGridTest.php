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
    private const GRID_NAME = 'oauth-client-backend-grid';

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
     * @dataProvider frontendParameterDataProvider
     */
    public function testOwnersMatchApplications(mixed $frontend, bool $expectFrontendApplication): void
    {
        $response = $this->client->requestGrid([
            'gridName'      => self::GRID_NAME,
            self::GRID_NAME => ['frontend' => $frontend]
        ], [], true);
        $rows = self::getJsonResponseContent($response, 200)['data'];

        if ($expectFrontendApplication) {
            /** @var CustomerUser $owner */
            $owner = $this->getReference(LoadCustomerUserData::EMAIL);
            $applicationName = 'test front application';
            $otherApplicationName = 'test application';
        } else {
            /** @var User $owner */
            $owner = $this->getReference(LoadUser::USER);
            $applicationName = 'test application';
            $otherApplicationName = 'test front application';
        }

        $rowNames = array_column($rows, 'name');
        self::assertNotContains($otherApplicationName, $rowNames);

        $applicationRows = array_values(array_filter(
            $rows,
            static fn (array $row) => $row['name'] === $applicationName
        ));
        self::assertCount(1, $applicationRows, sprintf('The "%s" application is not in the grid.', $applicationName));
        self::assertStringContainsString($owner->getFullName(), $applicationRows[0]['owner']);
    }

    public static function frontendParameterDataProvider(): array
    {
        return [
            'string "false"' => ['false', false],
            'string "0"'     => ['0', false],
            'string "t"'     => ['t', false],
            'string "true"'  => ['true', true],
            'string "1"'     => ['1', true],
        ];
    }
}
