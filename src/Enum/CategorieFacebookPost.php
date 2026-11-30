<?php

namespace App\Enum;

enum CategorieFacebookPost: string
{
    case Club = 'club';
    case Stages = 'stages';
    case CoursParticulier = 'cours_particulier';

    public function label(): string
    {
        return match ($this) {
            self::Club => 'Club',
            self::Stages => 'Stages',
            self::CoursParticulier => 'Cours particuliers',
        };
    }
}
