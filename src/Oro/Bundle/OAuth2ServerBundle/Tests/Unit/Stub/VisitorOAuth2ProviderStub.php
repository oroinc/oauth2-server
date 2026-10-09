<?php

declare(strict_types=1);

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\Stub;

use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Security\Authentication\Provider\VisitorOAuth2Provider;
use Psr\Http\Message\ServerRequestInterface;

class VisitorOAuth2ProviderStub extends VisitorOAuth2Provider
{
    public function getUser(Client $client, ServerRequestInterface $request): object
    {
        return parent::getUser($client, $request);
    }
}
