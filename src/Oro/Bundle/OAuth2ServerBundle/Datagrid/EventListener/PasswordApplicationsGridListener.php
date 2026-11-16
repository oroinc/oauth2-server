<?php

namespace Oro\Bundle\OAuth2ServerBundle\Datagrid\EventListener;

use Oro\Bundle\DataGridBundle\Event\BuildBefore;
use Oro\Bundle\FeatureToggleBundle\Checker\FeatureChecker;

/**
 * Hide password grant type applications if the login form feature is disabled.
 */
class PasswordApplicationsGridListener
{
    public function __construct(
        protected readonly FeatureChecker $featureChecker,
        protected readonly string $loginPasswordFeature
    ) {
    }

    public function onBuildBefore(BuildBefore $event): void
    {
        if ($this->featureChecker->isFeatureEnabled($this->loginPasswordFeature)) {
            return;
        }

        $config = $event->getConfig();
        $query = $config->getOrmQuery();
        $query->addAndWhere('client.grants != \'password\'');
    }
}
