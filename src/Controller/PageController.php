<?php

namespace App\Controller;

use App\Repository\MoniteurRepository;
use App\Repository\TarifRepository;
use App\Repository\TemoignageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    #[Route('/equi-handi', name: 'app_equi_handi')]
    public function equiHandi(
        MoniteurRepository $repo,
        TarifRepository $tarifRepo,
        TemoignageRepository $temoignageRepo,
    ): Response {
        return $this->render('page/equi-handi.html.twig', [
            'moniteurs' => $repo->findAllOrdered(),
            'handi' => $tarifRepo->findByCategorie('handi'),
            'temoignages' => $temoignageRepo->findActiveTemoignages(),
        ]);
    }

    #[Route('/infrastructures', name: 'app_infrastructures')]
    public function infrastructure(): Response
    {
        return $this->render('page/infrastructures.html.twig');
    }

    #[Route('/a-propos', name: 'app_a_propos')]
    public function aPropos(): Response
    {
        return $this->render('page/a-propos.html.twig');
    }
}
