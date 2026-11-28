<?php

namespace Oro\Bundle\OAuth2ServerBundle\Autocomplete;

use Oro\Bundle\FormBundle\Autocomplete\SearchHandlerInterface;
use Oro\Bundle\UserBundle\Autocomplete\UserAclHandler;

/**
 * Restricts the ACL user autocomplete to service accounts.
 */
class ServiceAccountUserSearchHandler implements SearchHandlerInterface
{
    public function __construct(
        private readonly UserAclHandler $userAclHandler
    ) {
    }

    #[\Override]
    public function search($query, $page, $perPage, $searchById = false)
    {
        return $this->userAclHandler->searchWithCriteria(
            $query,
            $page,
            $perPage,
            $searchById,
            ['serviceAccount' => true]
        );
    }

    #[\Override]
    public function getProperties()
    {
        return $this->userAclHandler->getProperties();
    }

    #[\Override]
    public function getEntityName()
    {
        return $this->userAclHandler->getEntityName();
    }

    #[\Override]
    public function convertItem($item)
    {
        return $this->userAclHandler->convertItem($item);
    }
}
