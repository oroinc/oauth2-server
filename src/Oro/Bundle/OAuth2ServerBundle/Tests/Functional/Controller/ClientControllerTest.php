<?php

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Functional\Controller;

use Doctrine\Persistence\ObjectManager;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Tests\Functional\DataFixtures\LoadClientCredentialsClient;
use Oro\Bundle\TestFrameworkBundle\Test\WebTestCase;
use Oro\Bundle\TestFrameworkBundle\Tests\Functional\DataFixtures\LoadUser;
use Oro\Bundle\UserBundle\Entity\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * @dbIsolationPerTest
 */
class ClientControllerTest extends WebTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        $this->initClient([], self::generateBasicAuthHeader());

        $this->loadFixtures([LoadClientCredentialsClient::class]);
    }

    public function testCannotCreateClientForNonServiceAccount(): void
    {
        /** @var User $owner */
        $owner = $this->getReference(LoadUser::USER);
        self::assertFalse($owner->isServiceAccount());

        $name = 'Forbidden OAuth Application';

        $crawler = $this->client->request(
            'GET',
            $this->getUrl('oro_oauth2_server_client_create', [
                'entityClass' => User::class,
                'entityId' => $owner->getId()
            ])
        );

        self::assertHtmlResponseStatusCodeEquals($this->client->getResponse(), Response::HTTP_OK);

        $form = $crawler->filter('form[name="oro_oauth2_client"]')->form();
        $form['oro_oauth2_client[name]'] = $name;

        $this->client->submit($form);

        $this->assertOwnerValidationError();

        $this->getEntityManager()->clear();

        self::assertNull(
            $this->getEntityManager()
                ->getRepository(Client::class)
                ->findOneBy(['name' => $name])
        );
    }

    /**
     * @dataProvider editClientRequestsDataProvider
     */
    public function testCannotEditClientForNonServiceAccount(
        string $method,
        string $route,
        bool $isWidget
    ): void {
        /** @var Client $client */
        $client = $this->getReference(LoadClientCredentialsClient::OAUTH_CLIENT_REFERENCE);

        $clientId = $client->getId();
        $originalName = $client->getName();
        $parameters = ['id' => $clientId];
        if ($isWidget) {
            $parameters['_wid'] = '00000000-0000-4000-8000-000000000001';
            $parameters['_widgetContainer'] = 'dialog';
        }

        $crawler = $this->client->request(
            $method,
            $this->getUrl($route, $parameters),
            $method === 'POST' ? ['oro_oauth2_client' => ['name' => 'Updated OAuth Application']] : []
        );

        self::assertHtmlResponseStatusCodeEquals($this->client->getResponse(), Response::HTTP_OK);
        self::assertCount(0, $crawler->filter('form[name="oro_oauth2_client"]'));
        self::assertSame(
            self::getContainer()->get('translator')->trans('oro.oauth2server.client.edit_not_allowed_message'),
            $crawler->filter('.alert-warning .message')->text()
        );

        if ($isWidget) {
            self::assertCount(1, $crawler->filter('.widget-content'));
            self::assertCount(1, $crawler->filter('.widget-actions button[type="reset"]'));
            self::assertCount(0, $crawler->filter('.widget-actions [type="submit"]'));
        }

        $this->getEntityManager()->clear();

        $savedClient = $this->getEntityManager()
            ->getRepository(Client::class)
            ->find($clientId);

        self::assertSame($originalName, $savedClient->getName());
    }

    public function editClientRequestsDataProvider(): array
    {
        return [
            'backoffice page GET' => ['GET', 'oro_oauth2_update', false],
            'backoffice page POST' => ['POST', 'oro_oauth2_update', false],
            'backoffice dialog GET' => ['GET', 'oro_oauth2_update', true],
            'backoffice dialog POST' => ['POST', 'oro_oauth2_update', true],
            'user page GET' => ['GET', 'oro_oauth2_server_client_update', false],
            'user page POST' => ['POST', 'oro_oauth2_server_client_update', false],
            'user dialog GET' => ['GET', 'oro_oauth2_server_client_update', true],
            'user dialog POST' => ['POST', 'oro_oauth2_server_client_update', true],
        ];
    }

    public function testCannotActivateClientForNonServiceAccount(): void
    {
        /** @var Client $client */
        $client = $this->getReference(LoadClientCredentialsClient::OAUTH_CLIENT_REFERENCE);

        $clientId = $client->getId();
        $client->setActive(false);
        $this->getEntityManager()->flush();

        $this->ajaxRequest(
            'POST',
            $this->getUrl('oro_oauth2_server_client_activate', [
                'id' => $clientId
            ])
        );

        self::assertResponseStatusCodeEquals(
            $this->client->getResponse(),
            Response::HTTP_BAD_REQUEST
        );

        $this->getEntityManager()->clear();

        $savedClient = $this->getEntityManager()
            ->getRepository(Client::class)
            ->find($clientId);

        self::assertFalse($savedClient->isActive());
    }

    public function testServiceAccountCanEditAndActivateClient(): void
    {
        /** @var Client $client */
        $client = $this->getReference(LoadClientCredentialsClient::OAUTH_CLIENT_REFERENCE);

        /** @var User $owner */
        $owner = $this->getReference(LoadUser::USER);
        $owner->setServiceAccount(true);
        $this->getEntityManager()->flush();

        $clientId = $client->getId();
        $newName = 'Updated Service Account Application';

        $crawler = $this->client->request(
            'GET',
            $this->getUrl('oro_oauth2_update', ['id' => $clientId])
        );

        $form = $crawler->filter('form[name="oro_oauth2_client"]')->form();
        $form['oro_oauth2_client[name]'] = $newName;

        $this->client->submit($form);

        $this->getEntityManager()->clear();

        $client = $this->getEntityManager()
            ->getRepository(Client::class)
            ->find($clientId);

        self::assertSame($newName, $client->getName());

        $client->setActive(false);
        $this->getEntityManager()->flush();

        $this->ajaxRequest(
            'POST',
            $this->getUrl('oro_oauth2_server_client_activate', [
                'id' => $clientId
            ])
        );

        self::assertResponseStatusCodeEquals(
            $this->client->getResponse(),
            Response::HTTP_OK
        );

        $this->getEntityManager()->clear();

        $client = $this->getEntityManager()
            ->getRepository(Client::class)
            ->find($clientId);

        self::assertTrue($client->isActive());
    }

    public function testCannotCreateClientWithNonServiceOwnerViaSystemForm(): void
    {
        /** @var User $owner */
        $owner = $this->getReference(LoadUser::USER);
        self::assertFalse($owner->isServiceAccount());

        $name = 'Forbidden System OAuth Application';

        $crawler = $this->client->request(
            'GET',
            $this->getUrl('oro_oauth2_create')
        );

        self::assertHtmlResponseStatusCodeEquals(
            $this->client->getResponse(),
            Response::HTTP_OK
        );

        $form = $crawler->filter('form[name="oro_oauth2_client"]')->form();

        $form['oro_oauth2_client[name]'] = $name;
        $form['oro_oauth2_client[grants]'] = Client::CLIENT_CREDENTIALS;
        $form['oro_oauth2_client[owner]'] = $owner->getId();

        $this->client->submit($form);

        $this->assertOwnerValidationError();

        $this->getEntityManager()->clear();

        self::assertNull(
            $this->getEntityManager()
                ->getRepository(Client::class)
                ->findOneBy(['name' => $name])
        );
    }

    private function assertOwnerValidationError(): void
    {
        $message = self::getContainer()
            ->get('translator')
            ->trans(
                'oro.oauth2server.client.owner.not_service_account.message',
                [],
                'validators'
            );

        self::assertStringContainsString(
            $message,
            html_entity_decode(
                $this->client->getResponse()->getContent(),
                ENT_QUOTES | ENT_HTML5
            )
        );
    }

    private function getEntityManager(): ObjectManager
    {
        return self::getContainer()
            ->get('doctrine')
            ->getManager();
    }
}
