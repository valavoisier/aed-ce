<?php

namespace App\Controller;

use App\Enum\CategorieFacebookPost;
use App\Enum\JourSemaine;
use App\Repository\FacebookPostRepository;
use App\Repository\PlanningRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PlanningController extends AbstractController
{
    #[Route('/planning', name: 'app_planning')]
    public function index(PlanningRepository $repository, FacebookPostRepository $facebookPosts): Response
    {
        // Un jour vide reste présent (tableau vide) afin que les 7 colonnes
        // de la maquette s'affichent toujours, même sans cours ce jour-là.
        $planning = array_fill_keys(
            array_map(static fn (JourSemaine $jour): string => $jour->value, JourSemaine::cases()),
            [],
        );

        foreach ($repository->findVisibleOrdered() as $cours) {
            $planning[$cours->getJour()->value][] = $cours;
        }

        return $this->render('planning/index.html.twig', [
            'planning' => $planning,
            'facebookPosts' => $facebookPosts->findVisibleByCategorie(CategorieFacebookPost::CoursParticulier->value),
        ]);
    }
}
