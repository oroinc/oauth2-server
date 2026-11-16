<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\Datagrid\EventListener;

use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\DataGridBundle\Datagrid\Common\DatagridConfiguration;
use Oro\Bundle\DataGridBundle\Datagrid\Datagrid;
use Oro\Bundle\DataGridBundle\Datagrid\ParameterBag;
use Oro\Bundle\DataGridBundle\Datasource\ResultRecord;
use Oro\Bundle\DataGridBundle\Event\BuildAfter;
use Oro\Bundle\DataGridBundle\Event\BuildBefore;
use Oro\Bundle\DataGridBundle\Event\OrmResultAfter;
use Oro\Bundle\OAuth2ServerBundle\Datagrid\EventListener\OwnerClientDatagridListener;
use Oro\Bundle\UserBundle\Entity\User;
use PHPUnit\Framework\MockObject\MockObject;

class OwnerClientDatagridListenerTest extends \PHPUnit\Framework\TestCase
{
    /** @var ManagerRegistry|MockObject */
    private $doctrine;

    /** @var OwnerClientDatagridListener */
    private $listener;

    #[\Override]
    protected function setUp(): void
    {
        $this->doctrine = $this->createMock(ManagerRegistry::class);

        $this->listener = new OwnerClientDatagridListener($this->doctrine);
    }

    private function getDatagrid(mixed $frontend): Datagrid
    {
        $parameters = new ParameterBag();
        $parameters->set('frontend', $frontend);

        return new Datagrid('test', DatagridConfiguration::create(['columns' => []]), $parameters);
    }

    /**
     * @dataProvider frontendParameterDataProvider
     */
    public function testAddOwnerColumn(mixed $frontend, string $ownerClass, string $ownerLabel): void
    {
        $datagrid = $this->getDatagrid($frontend);

        $this->listener->addOwnerColumn(new BuildAfter($datagrid));

        self::assertEquals($ownerLabel, $datagrid->getConfig()->offsetGetByPath('[columns][owner][label]'));
    }

    /**
     * @dataProvider frontendParameterDataProvider
     */
    public function testAddOwnerData(mixed $frontend, string $ownerClass, string $ownerLabel): void
    {
        $owner = new class () {
            public function getId(): int
            {
                return 10;
            }
        };

        $query = $this->createMock(AbstractQuery::class);
        $query->expects(self::once())
            ->method('getResult')
            ->willReturn([$owner]);
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('select')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('from')
            ->with($ownerClass, 'o')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('where')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('ids', [10])
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('getQuery')
            ->willReturn($query);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('createQueryBuilder')
            ->willReturn($qb);
        $this->doctrine->expects(self::once())
            ->method('getManagerForClass')
            ->with($ownerClass)
            ->willReturn($em);

        $record = new ResultRecord(['ownerEntityId' => 10]);

        $this->listener->addOwnerData(new OrmResultAfter($this->getDatagrid($frontend), [$record]));

        self::assertSame($owner, $record->getValue('owner'));
    }

    /**
     * @dataProvider normalizeFrontendParameterDataProvider
     */
    public function testNormalizeFrontendParameter(mixed $frontend, bool $expected): void
    {
        $datagrid = $this->getDatagrid($frontend);

        $this->listener->normalizeFrontendParameter(new BuildBefore($datagrid, $datagrid->getConfig()));

        self::assertSame($expected, $datagrid->getParameters()->get('frontend'));
    }

    public static function normalizeFrontendParameterDataProvider(): array
    {
        return [
            'false'          => [false, false],
            'string "false"' => ['false', false],
            'string "0"'     => ['0', false],
            'string "t"'     => ['t', false],
            'string "y"'     => ['y', false],
            'true'           => [true, true],
            'string "true"'  => ['true', true],
            'string "1"'     => ['1', true],
        ];
    }

    public function testNormalizeFrontendParameterWhenParameterIsNotSet(): void
    {
        $datagrid = new Datagrid('test', DatagridConfiguration::create([]), new ParameterBag());

        $this->listener->normalizeFrontendParameter(new BuildBefore($datagrid, $datagrid->getConfig()));

        self::assertFalse($datagrid->getParameters()->has('frontend'));
    }

    public static function frontendParameterDataProvider(): array
    {
        return [
            'false'          => [false, User::class, 'oro.user.entity_label'],
            'string "false"' => ['false', User::class, 'oro.user.entity_label'],
            'string "0"'     => ['0', User::class, 'oro.user.entity_label'],
            'true'           => [true, CustomerUser::class, 'oro.customer.customeruser.entity_label'],
            'string "true"'  => ['true', CustomerUser::class, 'oro.customer.customeruser.entity_label'],
            'string "1"'     => ['1', CustomerUser::class, 'oro.customer.customeruser.entity_label'],
        ];
    }
}
