<?php

namespace App\Tests\Controller;

use App\Entity\Planning;
use App\Enum\CategoriePlanning;
use App\Enum\JourSemaine;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PlanningControllerTest extends WebTestCase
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

    public function testHiddenCourseIsNeverDisplayed(): void
    {
        $this->createCours(JourSemaine::Lundi, '08:00', '09:00', 'Cours masqué', CategoriePlanning::CoursParticulier, masque: true);
        $this->createCours(JourSemaine::Lundi, '09:00', '10:00', 'Cours visible', CategoriePlanning::CoursParticulier);

        $this->client->request('GET', '/planning');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.planning-row', 'Cours visible');
        self::assertSelectorTextNotContains('.planning-row', 'Cours masqué');
    }

    public function testCoursesAreOrderedByWeekdayNotAlphabetically(): void
    {
        // Inséré volontairement dans le désordre : un tri alphabétique placerait
        // "dimanche" avant "lundi", ce qui ne doit jamais se produire.
        $this->createCours(JourSemaine::Dimanche, '10:00', '11:00', 'Cours du dimanche', CategoriePlanning::CoursCheval);
        $this->createCours(JourSemaine::Lundi, '09:00', '10:00', 'Cours du lundi', CategoriePlanning::CoursCheval);

        $this->client->request('GET', '/planning');

        self::assertResponseIsSuccessful();
        $headers = $this->client->getCrawler()->filter('.card-header')->each(static fn ($node) => trim($node->text()));

        self::assertSame(
            ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'],
            $headers,
        );
    }

    public function testCategoryBadgeClassAndDescriptionAreRendered(): void
    {
        $this->createCours(JourSemaine::Mardi, '18:00', '19:00', 'Galop 6-7 Dressage', CategoriePlanning::CoursCheval, description: 'Groupe Adultes');

        $this->client->request('GET', '/planning');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.card.text-bg-warning[data-categorie="cours_cheval"]');
        self::assertSelectorTextContains('.card.text-bg-warning', 'Galop 6-7 Dressage');
        self::assertSelectorTextContains('.card.text-bg-warning', 'Groupe Adultes');
    }

    private function createCours(
        JourSemaine $jour,
        string $heureDebut,
        string $heureFin,
        string $titre,
        CategoriePlanning $categorie,
        ?string $description = null,
        bool $masque = false,
    ): void {
        $this->entityManager->persist(
            (new Planning())
                ->setJour($jour)
                ->setHeureDebut(new \DateTimeImmutable($heureDebut))
                ->setHeureFin(new \DateTimeImmutable($heureFin))
                ->setTitre($titre)
                ->setCategorie($categorie)
                ->setDescription($description)
                ->setMasque($masque)
        );
        $this->entityManager->flush();
    }
}
