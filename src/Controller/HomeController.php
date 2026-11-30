<?php

namespace App\Controller;

use App\Enum\CategorieFacebookPost;
use App\Repository\FacebookPostRepository;
use App\Repository\MoniteurRepository;
use App\Repository\CavalerieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(MoniteurRepository $repo, CavalerieRepository $cavalerieRepo, FacebookPostRepository $facebookPosts): Response
    {
        $moniteurs = $repo->findAllOrdered();

        return $this->render('home/index.html.twig', [
            'moniteurs' => $moniteurs,
            'nbEquides' => $cavalerieRepo->count([]),
            'facebookPosts' => $facebookPosts->findVisibleByCategories([
                CategorieFacebookPost::Club->value,
                CategorieFacebookPost::Stages->value,
            ]),
        ]);
    }
}
