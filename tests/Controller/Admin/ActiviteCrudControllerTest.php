<?php

namespace App\Tests\Controller\Admin;

use App\Controller\Admin\ActiviteCrudController;
use App\Entity\Activite;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ActiviteCrudControllerTest extends WebTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==';

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private Filesystem $filesystem;
    private string $uploadDir;
    private string $prefix;

    /** @var list<string> */
    private array $existingFiles = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The sqlite ":memory:" test database only survives for the lifetime of this container.
        $this->client->disableReboot();

        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $this->filesystem = new Filesystem();
        $this->uploadDir = static::getContainer()->getParameter('kernel.project_dir').'/'.ActiviteCrudController::IMAGE_UPLOAD_DIR;
        $this->prefix = 'test-galerie-'.bin2hex(random_bytes(4));
        $this->existingFiles = glob($this->uploadDir.'*') ?: [];
    }

    protected function tearDown(): void
    {
        // Uploaded files get random names: remove whatever was not there before the test.
        foreach (array_diff(glob($this->uploadDir.'*') ?: [], $this->existingFiles) as $file) {
            $this->filesystem->remove($file);
        }
        foreach (glob(sys_get_temp_dir().'/'.$this->prefix.'*') ?: [] as $file) {
            $this->filesystem->remove($file);
        }

        parent::tearDown();
    }

    public function testDeletingAndAddingImagesInTheSameSave(): void
    {
        $activite = $this->createActivite(['a', 'b', 'c']);

        $this->save($activite, deleted: ['b'], uploads: 1);

        $galerie = $this->reloadGalerie($activite);
        self::assertCount(3, $galerie);
        self::assertSame([$this->file('a'), $this->file('c')], \array_slice($galerie, 0, 2));
        self::assertFileExists($this->uploadDir.$galerie[2]);
        self::assertFileDoesNotExist($this->uploadDir.$this->file('b'));
        self::assertFileExists($this->uploadDir.$this->file('a'));
    }

    public function testDeletingAllImagesAndAddingNewOnes(): void
    {
        $activite = $this->createActivite(['a', 'b']);

        $this->save($activite, deleted: ['a', 'b'], uploads: 2);

        $galerie = $this->reloadGalerie($activite);
        self::assertCount(2, $galerie);
        foreach ($galerie as $file) {
            self::assertFileExists($this->uploadDir.$file);
        }
        self::assertFileDoesNotExist($this->uploadDir.$this->file('a'));
        self::assertFileDoesNotExist($this->uploadDir.$this->file('b'));
    }

    public function testAddingImagesKeepsExistingOnes(): void
    {
        $activite = $this->createActivite(['a', 'b']);

        $this->save($activite, deleted: [], uploads: 2);

        $galerie = $this->reloadGalerie($activite);
        self::assertCount(4, $galerie);
        self::assertSame([$this->file('a'), $this->file('b')], \array_slice($galerie, 0, 2));
        self::assertFileExists($this->uploadDir.$galerie[3]);
    }

    public function testDeletingImagesWithoutAddingAny(): void
    {
        $activite = $this->createActivite(['a', 'b', 'c']);

        $this->save($activite, deleted: ['a'], uploads: 0);

        self::assertSame([$this->file('b'), $this->file('c')], $this->reloadGalerie($activite));
        self::assertFileDoesNotExist($this->uploadDir.$this->file('a'));
    }

    public function testSavingWithoutTouchingTheGalleryKeepsIt(): void
    {
        $activite = $this->createActivite(['a', 'b']);

        $this->save($activite, deleted: [], uploads: 0);

        self::assertSame([$this->file('a'), $this->file('b')], $this->reloadGalerie($activite));
        self::assertFileExists($this->uploadDir.$this->file('a'));
    }

    private function file(string $key): string
    {
        return $this->prefix.'-'.$key.'.png';
    }

    /**
     * @param list<string> $keys
     */
    private function createActivite(array $keys): Activite
    {
        $this->filesystem->mkdir($this->uploadDir);
        $files = [];
        foreach (['principale', 'encart', ...$keys] as $key) {
            $files[$key] = $this->file($key);
            $this->filesystem->dumpFile($this->uploadDir.$files[$key], base64_decode(self::PNG));
        }

        $activite = (new Activite())
            ->setTitre('Dressage')
            ->setSlug('dressage')
            ->setPosition(1)
            ->setImageEntete('cheval-bai.png')
            ->setCapo('Capo')
            ->setTitrePrincipal('Titre principal')
            ->setImagePrincipale($files['principale'])
            ->setSousTitre('Sous-titre')
            ->setDescription('Description')
            ->setTitreEncart('Encart')
            ->setImageEncart($files['encart'])
            ->setDescriptionEncart('Description encart')
            ->setGalerieImages(array_map(fn (string $key): string => $files[$key], $keys));

        $this->entityManager->persist($activite);
        $this->entityManager->flush();
        $this->entityManager->clear();

        return $activite;
    }

    /**
     * @param list<string> $deleted keys of the existing images removed from the gallery
     */
    private function save(Activite $activite, array $deleted, int $uploads): void
    {
        $this->client->loginUser($this->createAdmin());

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(ActiviteCrudController::class)
            ->setAction('edit')
            ->setEntityId($activite->getId())
            ->generateUrl();

        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="Activite"]')->form();
        $values = $form->getPhpValues();
        $values['Activite']['galerieImages']['deleted_files'] = json_encode(array_map($this->file(...), $deleted));

        $files = [];
        for ($i = 0; $i < $uploads; ++$i) {
            $path = sys_get_temp_dir().'/'.$this->prefix.'-upload-'.$i.'.png';
            file_put_contents($path, base64_decode(self::PNG));
            $files['Activite']['galerieImages']['file'][] = new UploadedFile($path, 'photo-'.$i.'.png', 'image/png', null, true);
        }

        $this->client->request('POST', $form->getUri(), $values, $files);

        self::assertResponseRedirects();
    }

    /**
     * @return list<string>
     */
    private function reloadGalerie(Activite $activite): array
    {
        $this->entityManager->clear();

        return $this->entityManager->find(Activite::class, $activite->getId())->getGalerieImages();
    }

    private function createAdmin(): User
    {
        $user = (new User())
            ->setEmail('admin-activite@example.test')
            ->setPrenom('Admin')
            ->setNom('Test')
            ->setPassword('not-used-in-tests')
            ->setAdmin(true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
