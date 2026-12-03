<?php

namespace App\Validator;

use App\Video\VideoEmbedResolver;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class SupportedVideoUrlValidator extends ConstraintValidator
{
    public function __construct(private readonly VideoEmbedResolver $resolver)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof SupportedVideoUrl) {
            throw new UnexpectedTypeException($constraint, SupportedVideoUrl::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value) || null === $this->resolver->resolve($value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', \is_string($value) ? $value : get_debug_type($value))
                ->addViolation();
        }
    }
}
