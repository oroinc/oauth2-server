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
use Oro\Bundle\DataGridBundle\Event\OrmResultAfter;
use Oro\Bundle\OAuth2ServerBundle\Datagrid\EventListener\OwnerClientDatagridListener;
use Oro\Bundle\UserBundle\Entity\User;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class OwnerClientDatagridListenerTest extends TestCase
{
    private ManagerRegistry&MockObject $doctrine;

    #[\Override]
    protected function setUp(): void
    {
        $this->doctrine = $this->createMock(ManagerRegistry::class);
    }

    private function getDatagrid(): Datagrid
    {
        return new Datagrid('test', DatagridConfiguration::create(['columns' => []]), new ParameterBag());
    }

    /**
     * @dataProvider ownerDataProvider
     */
    public function testAddOwnerColumn(string $ownerClass, string $ownerLabel): void
    {
        $listener = new OwnerClientDatagridListener($this->doctrine, $ownerClass, $ownerLabel);
        $datagrid = $this->getDatagrid();

        $listener->addOwnerColumn(new BuildAfter($datagrid));

        self::assertEquals($ownerLabel, $datagrid->getConfig()->offsetGetByPath('[columns][owner][label]'));
    }

    /**
     * @dataProvider ownerDataProvider
     */
    public function testAddOwnerData(string $ownerClass, string $ownerLabel): void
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

        $listener = new OwnerClientDatagridListener($this->doctrine, $ownerClass, $ownerLabel);
        $listener->addOwnerData(new OrmResultAfter($this->getDatagrid(), [$record]));

        self::assertSame($owner, $record->getValue('owner'));
    }

    public static function ownerDataProvider(): array
    {
        return [
            'user'          => [User::class, 'oro.user.entity_label'],
            'customer user' => [CustomerUser::class, 'oro.customer.customeruser.entity_label'],
        ];
    }
}
