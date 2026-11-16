<?php

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\Datagrid\EventListener;

use Oro\Bundle\DataGridBundle\Datagrid\Common\DatagridConfiguration;
use Oro\Bundle\DataGridBundle\Datagrid\DatagridInterface;
use Oro\Bundle\DataGridBundle\Datasource\Orm\OrmQueryConfiguration;
use Oro\Bundle\DataGridBundle\Event\BuildBefore;
use Oro\Bundle\FeatureToggleBundle\Checker\FeatureChecker;
use Oro\Bundle\OAuth2ServerBundle\Datagrid\EventListener\PasswordApplicationsGridListener;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PasswordApplicationsGridListenerTest extends TestCase
{
    private FeatureChecker&MockObject $featureChecker;
    private PasswordApplicationsGridListener $passwordApplicationsGridListener;

    #[\Override]
    protected function setUp(): void
    {
        $this->featureChecker = $this->createMock(FeatureChecker::class);
        $this->passwordApplicationsGridListener = new PasswordApplicationsGridListener(
            $this->featureChecker,
            'login_password_feature'
        );
    }

    public function testOnBuildBeforeOnEnabledFeature(): void
    {
        $config = $this->createMock(DatagridConfiguration::class);
        $event = new BuildBefore($this->createMock(DatagridInterface::class), $config);

        $this->featureChecker->expects(self::once())
            ->method('isFeatureEnabled')
            ->with('login_password_feature')
            ->willReturn(true);

        $config->expects(self::never())
            ->method('getOrmQuery');

        $this->passwordApplicationsGridListener->onBuildBefore($event);
    }

    public function testOnBuildBeforeOnDisabledFeature(): void
    {
        $config = $this->createMock(DatagridConfiguration::class);
        $query = $this->createMock(OrmQueryConfiguration::class);
        $event = new BuildBefore($this->createMock(DatagridInterface::class), $config);

        $this->featureChecker->expects(self::once())
            ->method('isFeatureEnabled')
            ->with('login_password_feature')
            ->willReturn(false);

        $config->expects(self::once())
            ->method('getOrmQuery')
            ->willReturn($query);

        $query->expects(self::once())
            ->method('addAndWhere')
            ->with('client.grants != \'password\'');

        $this->passwordApplicationsGridListener->onBuildBefore($event);
    }
}
