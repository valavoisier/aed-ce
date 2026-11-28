<?php

namespace App\Tests\EventListener;

use App\Entity\Activite;
use App\EventListener\ActiviteDeleteListener;
use App\Repository\ActiviteRepository;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityDeletedEvent;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class ActiviteDeleteListenerTest extends TestCase
{
    private string $projectDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir().'/activite_listener_'.bin2hex(random_bytes(4));
        $this->filesystem->mkdir([$this->projectDir.'/public/uploads/activites', $this->projectDir.'/public/video']);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    public function testFilesOfDeletedActivityAreRemovedExceptSharedOnes(): void
    {
        foreach (['entete.png', 'principale.jpg', 'encart.jpg', 'galerie.jpg', 'partage.jpg'] as $file) {
            $this->filesystem->touch($this->projectDir.'/public/uploads/activites/'.$file);
        }
        $this->filesystem->touch($this->projectDir.'/public/video/fond.mp4');

        $deleted = $this->activite('entete.png', 'principale.jpg', 'encart.jpg', ['galerie.jpg', 'partage.jpg'], 'fond.mp4');
        $other = $this->activite('x.png', 'x.jpg', 'x2.jpg', ['partage.jpg'], null);

        $repository = $this->createStub(ActiviteRepository::class);
        $repository->method('findAll')->willReturn([$other]);

        (new ActiviteDeleteListener($repository, $this->filesystem, $this->projectDir))
            ->onAfterEntityDeleted(new AfterEntityDeletedEvent($deleted));

        foreach (['entete.png', 'principale.jpg', 'encart.jpg', 'galerie.jpg'] as $file) {
            self::assertFileDoesNotExist($this->projectDir.'/public/uploads/activites/'.$file);
        }
        self::assertFileExists($this->projectDir.'/public/uploads/activites/partage.jpg');
        self::assertFileDoesNotExist($this->projectDir.'/public/video/fond.mp4');
    }

    public function testOtherEntitiesAreIgnored(): void
    {
        $repository = $this->createMock(ActiviteRepository::class);
        $repository->expects(self::never())->method('findAll');

        (new ActiviteDeleteListener($repository, $this->filesystem, $this->projectDir))
            ->onAfterEntityDeleted(new AfterEntityDeletedEvent(new \stdClass()));
    }

    /**
     * @param list<string> $galerie
     */
    private function activite(string $entete, string $principale, string $encart, array $galerie, ?string $video): Activite
    {
        return (new Activite())
            ->setImageEntete($entete)
            ->setImagePrincipale($principale)
            ->setImageEncart($encart)
            ->setGalerieImages($galerie)
            ->setVideoFond($video);
    }
}
