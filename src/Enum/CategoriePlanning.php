<?php

namespace App\Enum;

enum CategoriePlanning: string
{
    case PoneyClub = 'poney_club';
    case CoursCheval = 'cours_cheval';
    case EquiHandi = 'equi_handi';
    case CoursParticulier = 'cours_particulier';

    public function label(): string
    {
        return match ($this) {
            self::PoneyClub => 'Poney-club',
            self::CoursCheval => 'Cours chevaux',
            self::EquiHandi => 'Equi-Handi',
            self::CoursParticulier => 'Cours particuliers',
        };
    }

    /**
     * Classe utilitaire Bootstrap utilisée pour colorer les mini-cards du planning.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::PoneyClub => 'text-bg-info',
            self::CoursCheval => 'text-bg-warning',
            self::EquiHandi => 'text-bg-success',
            self::CoursParticulier => 'text-bg-secondary',
        };
    }

    /**
     * Classe à appliquer aux horaires (<small>) pour rester lisibles sur les fonds
     * success/secondary : le CSS `.planning-course small` force sinon un gris qui
     * se fond dans ces arrière-plans.
     */
    public function timeTextClass(): string
    {
        return match ($this) {
            self::EquiHandi, self::CoursParticulier => 'text-white',
            default => '',
        };
    }
}
