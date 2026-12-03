<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::TARGET_PARAMETER | \Attribute::IS_REPEATABLE)]
class SupportedVideoUrl extends Constraint
{
    public function __construct(
        public string $message = 'L\'URL « {{ value }} » n\'est pas une vidéo YouTube ou Facebook publique valide.',
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
    }
}
