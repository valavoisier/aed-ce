<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Temoignage;
use App\Repository\TemoignageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TemoignageTest extends WebTestCase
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

    public function testRepositoryReturnsOnlyActiveTemoignagesSortedByOrdreThenId(): void
    {
        $this->createTemoignage('B', 2);
        $this->createTemoignage('Inactif', 0, false);
        $this->createTemoignage('A1', 1);
        $this->createTemoignage('A2', 1);
        $this->entityManager->flush();

        $temoignages = static::getContainer()->get(TemoignageRepository::class)->findActiveTemoignages();

        self::assertSame(['A1', 'A2', 'B'], array_map(static fn (Temoignage $t) => $t->getNom(), $temoignages));
    }

    public function testEquiHandiDisplaysActiveTemoignages(): void
    {
        $this->createTemoignage('Dupont', 1, true, 'photo.png', 'IME Les Pins');
        $this->createTemoignage('Martin', 2, true, null, null);
        $this->createTemoignage('Cache', 3, false);
        $this->entityManager->flush();

        $this->client->request('GET', '/equi-handi');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.testimonial');
        self::assertSelectorExists('.testimonial img[src$="uploads/temoignages/photo.png"]');
        self::assertSelectorCount(1, '.testimonial img');
        self::assertSelectorTextContains('.testimonial .rating', 'IME Les Pins');
        self::assertSelectorCount(1, '.testimonial .rating');
        self::assertSelectorTextNotContains('body', 'Cache');
        self::assertSelectorTextNotContains('body', 'Aucun témoignage disponible');
    }

    public function testEquiHandiDisplaysMessageWhenNoTemoignage(): void
    {
        $this->client->request('GET', '/equi-handi');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.testimonial');
        self::assertSelectorTextContains('body', 'Aucun témoignage disponible pour le moment.');
    }

    private function createTemoignage(string $nom, int $ordre, bool $actif = true, ?string $photo = null, ?string $etablissement = null): void
    {
        $this->entityManager->persist(
            (new Temoignage())
                ->setNom($nom)
                ->setPrenom('Prénom')
                ->setContenu('Contenu '.$nom)
                ->setOrdreAffichage($ordre)
                ->setActif($actif)
                ->setPhoto($photo)
                ->setEtablissement($etablissement)
        );
    }
}
