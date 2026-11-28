<?php

namespace App\Enum;

enum JourSemaine: string
{
    case Lundi = 'lundi';
    case Mardi = 'mardi';
    case Mercredi = 'mercredi';
    case Jeudi = 'jeudi';
    case Vendredi = 'vendredi';
    case Samedi = 'samedi';
    case Dimanche = 'dimanche';

    public function label(): string
    {
        return match ($this) {
            self::Lundi => 'Lundi',
            self::Mardi => 'Mardi',
            self::Mercredi => 'Mercredi',
            self::Jeudi => 'Jeudi',
            self::Vendredi => 'Vendredi',
            self::Samedi => 'Samedi',
            self::Dimanche => 'Dimanche',
        };
    }
}
