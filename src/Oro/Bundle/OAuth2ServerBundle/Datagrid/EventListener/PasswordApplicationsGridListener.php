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
        private FeatureChecker $featureChecker
    ) {
    }

    public function onBuildBefore(BuildBefore $event): void
    {
        $isFrontend = filter_var($event->getDatagrid()->getParameters()->get('frontend'), FILTER_VALIDATE_BOOLEAN);
        if ($isFrontend && $this->featureChecker->isFeatureEnabled('customer_user_login_password')) {
            return;
        }

        if (!$isFrontend && $this->featureChecker->isFeatureEnabled('user_login_password')) {
            return;
        }

        $config = $event->getConfig();
        $query = $config->getOrmQuery();
        $query->addAndWhere('client.grants != \'password\'');
    }
}
