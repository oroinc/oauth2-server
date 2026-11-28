<?php

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Behat\Context;

use Oro\Bundle\TestFrameworkBundle\Behat\Context\OroFeatureContext;
use Oro\Bundle\TestFrameworkBundle\Behat\Fixtures\FixtureLoaderAwareInterface;
use Oro\Bundle\TestFrameworkBundle\Behat\Fixtures\FixtureLoaderDictionary;
use Oro\Bundle\UserBundle\Entity\User;

class ServiceAccountContext extends OroFeatureContext implements FixtureLoaderAwareInterface
{
    use FixtureLoaderDictionary;

    /**
     * @Given the administrator is a Service Account
     */
    public function enableServiceAccountForAdministrator(): void
    {
        $admin = $this->fixtureLoader->getReference('admin');

        if (!$admin instanceof User) {
            throw new \RuntimeException('Admin reference not found.');
        }

        $manager = $this->getAppContainer()->get('doctrine')->getManager();
        $user = $manager->find(User::class, $admin->getId());

        if (!$user) {
            throw new \RuntimeException('Admin user not found.');
        }

        $user->setServiceAccount(true);
        $manager->flush();
    }

    /**
     * @Given I load OAuth notifications fixture
     */
    public function loadOAuthNotificationsFixture(): void
    {
        $this->fixtureLoader->loadFixtureFile(
            'OroOAuth2ServerBundle:manage_notifications_for_oauth_applications.yml'
        );
    }
}
