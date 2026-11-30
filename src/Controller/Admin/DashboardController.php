<?php

namespace App\Controller\Admin;

use App\Controller\Admin\CavalerieCrudController;
use App\Controller\Admin\MoniteurCrudController;
use App\Controller\Admin\PlanningCrudController;
use App\Controller\Admin\TarifCrudController;
use App\Controller\Admin\UserCrudController;
use App\Controller\Admin\ActiviteCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        $routeBuilder = $this->container->get(AdminUrlGenerator::class);
        $url = $routeBuilder->setController(CavalerieCrudController::class)->generateUrl();

        return $this->redirect($url);
        //return parent::index();

        // Option 1. You can make your dashboard redirect to some common page of your backend
        //
        // return $this->redirectToRoute('admin_user_index');

        // Option 2. You can make your dashboard redirect to different pages depending on the user
        //
        // if ('jane' === $this->getUser()->getUsername()) {
        //     return $this->redirectToRoute('...');
        // }

        // Option 3. You can render some custom template to display a proper dashboard with widgets, etc.
        // (tip: it's easier if your template extends from @EasyAdmin/page/content.html.twig)
        //
        // return $this->render('some/path/my-dashboard.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Administration');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');
        yield MenuItem::linkToRoute('Voir le site', 'fa fa-globe', 'app_home')->setLinkTarget('_blank');
        yield MenuItem::section('Contenu');
        yield MenuItem::linkTo(ActiviteCrudController::class, 'Activités', 'fas fa-list'); 
        yield MenuItem::linkTo(CavalerieCrudController::class, 'Équidés', 'fas fa-horse');
        yield MenuItem::linkTo(MoniteurCrudController::class, 'Moniteurs', 'fas fa-user');
        yield MenuItem::linkTo(TemoignageCrudController::class, 'Témoignages', 'fas fa-comments');
        yield MenuItem::linkTo(TarifCrudController::class, 'Tarifs', 'fas fa-euro');
        yield MenuItem::linkTo(PlanningCrudController::class, 'Planning', 'fas fa-calendar-alt');
        yield MenuItem::linkTo(FacebookPostCrudController::class, 'Publications Facebook', 'fab fa-facebook');
        yield MenuItem::section('Utilisateurs');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fas fa-users');
        // yield MenuItem::linkTo(SomeCrudController::class, 'The Label', 'fas fa-list');
    }
}
