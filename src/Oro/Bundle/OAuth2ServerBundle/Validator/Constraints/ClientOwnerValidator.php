<?php

namespace Oro\Bundle\OAuth2ServerBundle\Validator\Constraints;

use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Form\Type\SystemClientType;
use Oro\Bundle\OAuth2ServerBundle\Security\ClientOwnerEligibilityChecker;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Validates that OAuth 2.0 client with "client_credentials" grant is assigned to a user.
 */
class ClientOwnerValidator extends ConstraintValidator
{
    public function __construct(
        private readonly ClientOwnerEligibilityChecker $ownerEligibilityChecker
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function validate($value, Constraint $constraint)
    {
        if (!$constraint instanceof ClientOwner) {
            throw new UnexpectedTypeException($constraint, ClientOwner::class);
        }
        if (!$value instanceof Client) {
            throw new UnexpectedTypeException($value, Client::class);
        }

        $grants = $value->getGrants();
        if (null === $grants || !\in_array('client_credentials', $grants, true)) {
            return;
        }

        if (!$value->getOwnerEntityClass() || !$value->getOwnerEntityId()) {
            $this->context->buildViolation($constraint->message)
                ->atPath(SystemClientType::OWNER_FIELD)
                ->addViolation();

            return;
        }

        if (!$this->ownerEligibilityChecker->isEligible($value)) {
            $violation = $this->context->buildViolation(
                $constraint->serviceAccountMessage
            );

            if (null === $value->getId()) {
                $violation->atPath(SystemClientType::OWNER_FIELD);
            }

            $violation->addViolation();
        }
    }
}
