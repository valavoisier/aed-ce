<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\Tarif;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ActivitesControllerTest extends WebTestCase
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

    public function testActivityWithoutMediaShowsNoGalleryNorVideo(): void
    {
        $this->createActivite('sans-media');

        $this->client->request('GET', '/activites/sans-media');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'Sans-media');
        self::assertSelectorNotExists('#activiteCarousel');
        self::assertSelectorNotExists('iframe');
        self::assertSelectorNotExists('.video-container');
    }

    public function testActivityWithGalleryOnly(): void
    {
        $this->createActivite('galerie', galerieImages: ['a.jpg', 'b.jpg']);

        $this->client->request('GET', '/activites/galerie');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '#activiteCarousel .carousel-item');
        self::assertSelectorNotExists('iframe');
    }

    public function testActivityWithVideosOnly(): void
    {
        $this->createActivite('videos', galerieVideos: ['https://www.youtube.com/embed/abc']);

        $this->client->request('GET', '/activites/videos');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#activiteCarousel');
        self::assertSelectorCount(1, 'iframe');
    }

    public function testActivityWithYouTubeAndFacebookVideosRendersMatchingEmbeds(): void
    {
        $this->createActivite('mixte', galerieVideos: [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.facebook.com/aed/videos/123456789/',
            'https://example.com/inconnue',
        ]);

        $this->client->request('GET', '/activites/mixte');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'iframe');
        self::assertSelectorExists('.ratio-16x9[data-video-provider="youtube"] iframe[src="https://www.youtube.com/embed/dQw4w9WgXcQ"]:not([height])');
        self::assertSelectorExists('.video-embed-fixed[data-video-provider="facebook"] iframe[height="600"][src^="https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Faed%2Fvideos%2F123456789%2F"][src$="height=600"]');
    }

    public function testFacebookReelIsRenderedInSidebar(): void
    {
        $this->createActivite('reel', galerieVideos: [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.facebook.com/reel/123456',
        ]);

        $this->client->request('GET', '/activites/reel');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'iframe');
        self::assertSelectorCount(1, '.col-md-8 iframe');
        self::assertSelectorExists('.col-md-8 [data-video-provider="youtube"] iframe');
        self::assertSelectorCount(1, '.sidebar .video-embed-portrait[data-video-provider="facebook"] iframe[title$=" 2"]');
    }

    public function testVideoUrlsAreValidated(): void
    {
        $activite = (new Activite())->setGalerieVideos([
            'https://www.facebook.com/aed/videos/1/',
            'https://youtu.be/abc',
            'https://vimeo.com/1',
        ]);

        $violations = static::getContainer()->get('validator')->validateProperty($activite, 'galerieVideos');

        self::assertCount(1, $violations);
        self::assertStringContainsString('https://vimeo.com/1', $violations[0]->getMessage());
    }

    public function testActivityWithGalleryAndVideosAndBackgroundVideo(): void
    {
        $this->createActivite('complet', galerieImages: ['a.jpg'], galerieVideos: ['https://www.youtube.com/embed/abc'], videoFond: 'fond.mp4');

        $this->client->request('GET', '/activites/complet');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '#activiteCarousel .carousel-item');
        self::assertSelectorCount(1, 'iframe');
        self::assertSelectorExists('.video-container video source[src$="video/fond.mp4"]');
    }

    public function testTarifsOfSelectedCategoriesAreDisplayed(): void
    {
        $this->entityManager->persist((new Tarif())->setTitre('Séance')->setCategorie('cat_a')->setPrix('12.5')->setOrdre(1));
        $this->createActivite('tarifs', categoriesTarifs: ['cat_a']);

        $this->client->request('GET', '/activites/tarifs');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.post-widget', 'Séance : 12,50 €');
    }

    public function testUnknownSlugReturnsNotFound(): void
    {
        $this->client->request('GET', '/activites/inconnue');

        self::assertResponseStatusCodeSame(404);
    }

    public function testMenuListsActivitiesAndHidesReplacedLegacyEntries(): void
    {
        $this->createActivite('pension', titre: 'Pension chevaux');

        $this->client->request('GET', '/activites');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.yamm-content a[href="/activites/pension"]');
        self::assertSelectorTextContains('.yamm-content a[href="/activites/pension"]', 'Pension chevaux');
        self::assertSelectorExists('.yamm-content a[href="/activites/cours-chevaux"]');
    }

    public function testLegacyRouteRendersActivityWhenItExistsInDatabase(): void
    {
        $this->createActivite('pension', titre: 'Pension chevaux');

        $this->client->request('GET', '/activites/pension');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.page-title h3', 'Pension chevaux');
    }

    /**
     * @param list<string> $galerieImages
     * @param list<string> $galerieVideos
     * @param list<string> $categoriesTarifs
     */
    private function createActivite(
        string $slug,
        array $galerieImages = [],
        array $galerieVideos = [],
        array $categoriesTarifs = [],
        ?string $videoFond = null,
        ?string $titre = null,
    ): void {
        $this->entityManager->persist(
            (new Activite())
                ->setTitre($titre ?? ucfirst($slug))
                ->setSlug($slug)
                ->setImageEntete('entete.png')
                ->setCapo('Capo')
                ->setTitrePrincipal(ucfirst($slug))
                ->setImagePrincipale('principale.jpg')
                ->setSousTitre('Sous-titre')
                ->setDescription('<p>Description</p>')
                ->setTitreEncart('Encart')
                ->setImageEncart('encart.jpg')
                ->setDescriptionEncart('<p>Description encart</p>')
                ->setGalerieImages($galerieImages)
                ->setGalerieVideos($galerieVideos)
                ->setCategoriesTarifs($categoriesTarifs)
                ->setVideoFond($videoFond)
                ->setPosition(1)
        );
        $this->entityManager->flush();
    }
}
