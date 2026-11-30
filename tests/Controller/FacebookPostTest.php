<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\FacebookPost;
use App\Enum\CategorieFacebookPost;
use App\Repository\FacebookPostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class FacebookPostTest extends WebTestCase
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

    public function testRepositoryReturnsOnlyVisiblePostsSortedByOrdre(): void
    {
        $this->createPost(CategorieFacebookPost::Club, 'sans-ordre', null);
        $this->createPost(CategorieFacebookPost::Stages, 'second', 2);
        $this->createPost(CategorieFacebookPost::Club, 'masque', 1, true);
        $this->createPost(CategorieFacebookPost::Club, 'premier', 1);
        $this->entityManager->flush();

        $repository = static::getContainer()->get(FacebookPostRepository::class);

        self::assertSame(['premier', 'second', 'sans-ordre'], $this->names($repository->findVisible()));
        self::assertSame(['premier', 'sans-ordre'], $this->names($repository->findVisibleByCategorie('club')));
        self::assertSame(['second'], $this->names($repository->findVisibleByCategorie('stages')));
    }

    public function testHomeDisplaysVisiblePostsInSwiper(): void
    {
        $this->createPost(CategorieFacebookPost::Club, 'club', 1);
        $this->createPost(CategorieFacebookPost::Stages, 'stage', 2);
        $this->createPost(CategorieFacebookPost::Club, 'masque', 3, true);
        $this->createPost(CategorieFacebookPost::CoursParticulier, 'particulier', 4);
        $this->entityManager->flush();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.swiper-courses .swiper-slide iframe');
        self::assertSelectorNotExists('.swiper-courses iframe[title="particulier"]');
        self::assertSelectorExists('.swiper-courses iframe[title="club"]');
        self::assertSelectorNotExists('.swiper-courses iframe[title="masque"]');
    }

    public function testStagesPageDisplaysOnlyVisibleStagesPosts(): void
    {
        $this->createPost(CategorieFacebookPost::Club, 'club', 1);
        $this->createPost(CategorieFacebookPost::Stages, 'stage', 2);
        $this->createPost(CategorieFacebookPost::Stages, 'masque', 3, true);
        $this->createActivite('stages');
        $this->createActivite('balades');

        $this->client->request('GET', '/activites/stages');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.facebook-post iframe');
        self::assertSelectorExists('.facebook-post iframe[title="stage"]');

        $this->client->request('GET', '/activites/balades');

        self::assertSelectorNotExists('.facebook-post');
    }

    public function testPlanningPageDisplaysOnlyVisibleCoursParticulierPosts(): void
    {
        $this->createPost(CategorieFacebookPost::CoursParticulier, 'particulier', 1);
        $this->createPost(CategorieFacebookPost::CoursParticulier, 'masque', 2, true);
        $this->createPost(CategorieFacebookPost::Stages, 'stage', 3);
        $this->entityManager->flush();

        $this->client->request('GET', '/planning');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.facebook-post iframe');
        self::assertSelectorExists('.facebook-post iframe[title="particulier"]');
    }

    private function createPost(CategorieFacebookPost $categorie, string $name, ?int $ordre, bool $cache = false): void
    {
        $this->entityManager->persist(
            (new FacebookPost())
                ->setTitre($name)
                ->setCategorie($categorie)
                ->setIframe(sprintf('<iframe src="https://www.facebook.com/plugins/post.php?href=x" width="500" height="600" title="%s"></iframe>', $name))
                ->setCache($cache)
                ->setOrdre($ordre)
        );
    }

    /**
     * @param list<FacebookPost> $posts
     *
     * @return list<string>
     */
    private function names(array $posts): array
    {
        return array_map(static fn (FacebookPost $post): string => preg_match('/title="([^"]+)"/', $post->getIframe(), $m) ? $m[1] : '', $posts);
    }

    private function createActivite(string $slug): void
    {
        $this->entityManager->persist(
            (new Activite())
                ->setTitre(ucfirst($slug))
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
                ->setPosition(1)
        );
        $this->entityManager->flush();
    }
}
