<?php

namespace Oro\Bundle\OAuth2ServerBundle\Tests\Unit\Validator\Constraints;

use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Security\ClientOwnerEligibilityChecker;
use Oro\Bundle\OAuth2ServerBundle\Validator\Constraints\ClientOwner;
use Oro\Bundle\OAuth2ServerBundle\Validator\Constraints\ClientOwnerValidator;
use Oro\Bundle\UserBundle\Entity\User;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

class ClientOwnerValidatorTest extends ConstraintValidatorTestCase
{
    private ClientOwnerEligibilityChecker&MockObject $ownerEligibilityChecker;

    #[\Override]
    protected function createValidator(): ConstraintValidatorInterface
    {
        $this->ownerEligibilityChecker = $this->createMock(ClientOwnerEligibilityChecker::class);

        return new ClientOwnerValidator($this->ownerEligibilityChecker);
    }

    public function testInvalidConstraint()
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->validator->validate(new Client(), new NotBlank());
    }

    public function testInvalidValue()
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->validator->validate(new \stdClass(), new ClientOwner());
    }

    public function testOnEmptyGrants()
    {
        $this->validator->validate(new Client(), new ClientOwner());

        $this->assertNoViolation();
    }

    public function testOnClientGrantsAndUserClassAndId()
    {
        $constraint = new ClientOwner();
        $client = new Client();
        $client->setGrants(['client_credentials']);
        $client->setOwnerEntity(\stdClass::class, 1);
        $this->ownerEligibilityChecker
            ->expects(self::once())
            ->method('isEligible')
            ->with($client)
            ->willReturn(true);

        $this->validator->validate($client, $constraint);

        $this->assertNoViolation();
    }

    public function testOnNotClientGrantsAndEmptyUserClassAndId()
    {
        $constraint = new ClientOwner();
        $client = new Client();
        $client->setGrants(['test_grant']);

        $this->validator->validate($client, $constraint);

        $this->assertNoViolation();
    }

    public function testOnClientGrantsAndEmptyUserClassAndId()
    {
        $constraint = new ClientOwner();
        $client = new Client();
        $client->setGrants(['client_credentials']);

        $this->validator->validate($client, $constraint);

        $this->buildViolation($constraint->message)
            ->atPath('property.path.owner')
            ->assertRaised();
    }

    /**
     * @dataProvider ineligibleOwnerDataProvider
     */
    public function testIneligibleOwner(?int $clientId, string $expectedPath): void
    {
        $constraint = new ClientOwner();

        $client = $this->createPartialMock(Client::class, ['getId']);
        $client->method('getId')->willReturn($clientId);
        $client->setGrants([Client::CLIENT_CREDENTIALS]);
        $client->setOwnerEntity(User::class, 123);

        $this->ownerEligibilityChecker
            ->expects(self::once())
            ->method('isEligible')
            ->with($client)
            ->willReturn(false);

        $this->validator->validate($client, $constraint);

        $this->buildViolation($constraint->serviceAccountMessage)
            ->atPath($expectedPath)
            ->assertRaised();
    }

    public function ineligibleOwnerDataProvider(): array
    {
        return [
            'new client' => [null, 'property.path.owner'],
            'existing client' => [42, 'property.path'],
        ];
    }
}
