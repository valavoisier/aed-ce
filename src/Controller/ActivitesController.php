<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Enum\CategorieFacebookPost;
use App\Repository\ActiviteRepository;
use App\Repository\FacebookPostRepository;
use App\Repository\TarifRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ActivitesController extends AbstractController
{
    #[Route('/activites', name: 'app_activites')]
    public function index(ActiviteRepository $repository): Response
    {
        return $this->render('activites/index.html.twig', [
            'activites' => $repository->findAllOrdered(),
        ]);
    }

    // Pages statiques historiques : déclarées avant la route {slug} pour rester prioritaires.
    // Dès qu'une Activite portant le même slug existe en base, c'est elle qui est affichée.
    #[Route('/activites/poney-club', name: 'app_activites_poney_club')]
    public function poneyClub(ActiviteRepository $activites, TarifRepository $repo): Response
    {
        if ($activite = $activites->findOneBySlug('poney-club')) {
            return $this->renderActivite($activite, $repo);
        }

        return $this->render('activites/poney-club.html.twig', [
            'poneyClub' => $repo->findByCategorie('poney_club'),
            'stagePoney' => $repo->findByCategorie('stage_poney'),
        ]);
    }

    #[Route('/activites/cours-chevaux', name: 'app_activites_cours_chevaux')]
    public function coursChevaux(ActiviteRepository $activites, TarifRepository $repo): Response
    {
        if ($activite = $activites->findOneBySlug('cours-chevaux')) {
            return $this->renderActivite($activite, $repo);
        }

        return $this->render('activites/cours-chevaux.html.twig', [
            'centreEquestre' => $repo->findByCategorie('centre_equestre'),
            'stageCheval' => $repo->findByCategorie('stage_cheval'),
        ]);
    }

    #[Route('/activites/pension', name: 'app_activites_pension')]
    public function pension(ActiviteRepository $activites, TarifRepository $repo): Response
    {
        if ($activite = $activites->findOneBySlug('pension')) {
            return $this->renderActivite($activite, $repo);
        }

        return $this->render('activites/pension.html.twig', [
            'pension' => $repo->findByCategorie('pension'),
        ]);
    }

    #[Route('/activites/{slug}', name: 'app_activites_show', requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])]
    public function show(
        #[MapEntity(mapping: ['slug' => 'slug'])] Activite $activite,
        TarifRepository $tarifRepository,
        FacebookPostRepository $facebookPosts,
    ): Response {
        return $this->renderActivite($activite, $tarifRepository, $facebookPosts);
    }

    private function renderActivite(Activite $activite, TarifRepository $tarifRepository, ?FacebookPostRepository $facebookPosts = null): Response
    {
        $tarifs = [];
        foreach ($activite->getCategoriesTarifs() as $categorie) {
            if ([] !== $items = $tarifRepository->findByCategorie($categorie)) {
                $tarifs[$categorie] = $items;
            }
        }

        // La page Stages est l'Activite de slug « stages » : on y intègre les publications Facebook correspondantes.
        $stagesPosts = 'stages' === $activite->getSlug() && $facebookPosts
            ? $facebookPosts->findVisibleByCategorie(CategorieFacebookPost::Stages->value)
            : [];

        return $this->render('activites/show.html.twig', [
            'activite' => $activite,
            'tarifs' => $tarifs,
            'facebookPosts' => $stagesPosts,
        ]);
    }
}
