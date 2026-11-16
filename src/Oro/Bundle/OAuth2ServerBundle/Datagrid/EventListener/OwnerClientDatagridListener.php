<?php

namespace Oro\Bundle\OAuth2ServerBundle\Datagrid\EventListener;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\DataGridBundle\Event\BuildAfter;
use Oro\Bundle\DataGridBundle\Event\OrmResultAfter;

/**
 * The listener that adds client owner column.
 */
class OwnerClientDatagridListener
{
    public function __construct(
        protected readonly ManagerRegistry $doctrine,
        protected readonly string $ownerClass,
        protected readonly string $ownerLabel
    ) {
    }

    public function addOwnerColumn(BuildAfter $event): void
    {
        $config = $event->getDatagrid()->getConfig();
        $config->offsetSetByPath(
            '[columns]',
            array_merge(
                $config->offsetGetByPath('[columns]'),
                [
                    'owner' => [
                        'label'         => $this->ownerLabel,
                        'type'          => 'twig',
                        'frontend_type' => 'html',
                        'template'      => '@OroOAuth2Server/Client/Datagrid/owners.html.twig',
                        'translatable'  => true,
                        'editable'      => false,
                        'renderable'    => true
                    ]
                ]
            )
        );
    }

    public function addOwnerData(OrmResultAfter $event): void
    {
        $ownerIds = [];
        foreach ($event->getRecords() as $record) {
            $ownerIds[] = $record->getValue('ownerEntityId');
        }

        $ownerIds = array_unique($ownerIds);
        if (count($ownerIds) === 0) {
            return;
        }

        $owners = $this->getOwners(array_unique($ownerIds));
        if (count($owners) === 0) {
            return;
        }

        foreach ($event->getRecords() as $record) {
            $ownerId = $record->getValue('ownerEntityId');
            if (!$ownerId || !array_key_exists($ownerId, $owners)) {
                continue;
            }

            $record->setValue('owner', $owners[$ownerId]);
        }
    }

    protected function getOwners(array $ownerIds): array
    {
        $qb = $this->doctrine->getManagerForClass($this->ownerClass)->createQueryBuilder()
            ->select('o')
            ->from($this->ownerClass, 'o')
            ->where('o.id in (:ids)')
            ->setParameter('ids', $ownerIds);

        $owners = $qb->getQuery()->getResult();
        $result = [];

        foreach ($owners as $owner) {
            $result[$owner->getId()] = $owner;
        }

        return $result;
    }
}
