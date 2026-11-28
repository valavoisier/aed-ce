<?php

namespace App\Twig;

use App\Entity\Activite;
use App\Repository\ActiviteRepository;
use Twig\Attribute\AsTwigFunction;

final readonly class ActiviteMenuExtension
{
    public function __construct(private ActiviteRepository $activiteRepository)
    {
    }

    /**
     * @return list<Activite>
     */
    #[AsTwigFunction('activites_menu')]
    public function getActivites(): array
    {
        return $this->activiteRepository->findAllOrdered();
    }
}
