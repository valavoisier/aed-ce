<?php

namespace App\Tests\Controller\Admin;

use App\Controller\Admin\PlanningCrudController;
use App\Entity\Planning;
use App\Entity\User;
use App\Enum\CategoriePlanning;
use App\Enum\JourSemaine;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PlanningCrudControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The sqlite ":memory:" test database only survives for the lifetime of this container.
        $this->client->disableReboot();

        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testAdminListIsOrderedByWeekdayThenStartTime(): void
    {
        $this->createCours(JourSemaine::Dimanche, '10:00', '11:00', 'Cours du dimanche', CategoriePlanning::CoursCheval);
        $this->createCours(JourSemaine::Lundi, '14:00', '15:00', 'Cours du lundi 14h', CategoriePlanning::CoursParticulier);
        $this->createCours(JourSemaine::Lundi, '09:00', '10:00', 'Cours du lundi 9h', CategoriePlanning::CoursParticulier);

        $this->client->loginUser($this->createAdmin());

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(PlanningCrudController::class)
            ->setAction('index')
            ->generateUrl();

        $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();

        $rows = $this->client->getCrawler()->filter('table.datagrid tbody tr')->each(
            static fn ($node) => $node->text(),
        );
        $titres = array_map(
            static fn (string $row): string => str_contains($row, 'Cours du lundi 9h') ? 'Cours du lundi 9h'
                : (str_contains($row, 'Cours du lundi 14h') ? 'Cours du lundi 14h' : 'Cours du dimanche'),
            $rows,
        );

        self::assertSame(
            ['Cours du lundi 9h', 'Cours du lundi 14h', 'Cours du dimanche'],
            $titres,
        );
    }

    private function createAdmin(): User
    {
        $user = (new User())
            ->setEmail('admin-planning@example.test')
            ->setPrenom('Admin')
            ->setNom('Test')
            ->setPassword('not-used-in-tests')
            ->setAdmin(true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createCours(
        JourSemaine $jour,
        string $heureDebut,
        string $heureFin,
        string $titre,
        CategoriePlanning $categorie,
    ): void {
        $this->entityManager->persist(
            (new Planning())
                ->setJour($jour)
                ->setHeureDebut(new \DateTimeImmutable($heureDebut))
                ->setHeureFin(new \DateTimeImmutable($heureFin))
                ->setTitre($titre)
                ->setCategorie($categorie)
        );
        $this->entityManager->flush();
    }
}
