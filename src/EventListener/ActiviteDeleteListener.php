<?php

namespace App\EventListener;

use App\Controller\Admin\ActiviteCrudController;
use App\Entity\Activite;
use App\Repository\ActiviteRepository;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityDeletedEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Removes from disk the files attached to an Activite once it has been deleted from EasyAdmin.
 * Files still referenced by another Activite are kept (several activities may share a file).
 * Replaced files are already handled by EasyAdmin's upload fields.
 */
final readonly class ActiviteDeleteListener
{
    public function __construct(
        private ActiviteRepository $activiteRepository,
        private Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    #[AsEventListener(event: AfterEntityDeletedEvent::class)]
    public function onAfterEntityDeleted(AfterEntityDeletedEvent $event): void
    {
        $activite = $event->getEntityInstance();

        if (!$activite instanceof Activite) {
            return;
        }

        $stillUsed = $this->collectReferencedFiles($this->activiteRepository->findAll());

        foreach ($activite->getImageFiles() as $image) {
            $this->remove(ActiviteCrudController::IMAGE_UPLOAD_DIR, $image, $stillUsed['images']);
        }

        if (null !== $activite->getVideoFond() && '' !== $activite->getVideoFond()) {
            $this->remove(ActiviteCrudController::VIDEO_UPLOAD_DIR, $activite->getVideoFond(), $stillUsed['videos']);
        }
    }

    /**
     * @param list<string> $stillUsed
     */
    private function remove(string $uploadDir, string $filename, array $stillUsed): void
    {
        // basename() empÃªche toute sortie du rÃ©pertoire d'upload via une valeur corrompue en base.
        $filename = basename($filename);

        if ('' === $filename || \in_array($filename, $stillUsed, true)) {
            return;
        }

        $this->filesystem->remove(rtrim($this->projectDir, '/\\').'/'.$uploadDir.$filename);
    }

    /**
     * @param list<Activite> $activites
     *
     * @return array{images: list<string>, videos: list<string>}
     */
    private function collectReferencedFiles(array $activites): array
    {
        $images = [];
        $videos = [];

        foreach ($activites as $activite) {
            array_push($images, ...$activite->getImageFiles());

            if (null !== $activite->getVideoFond()) {
                $videos[] = $activite->getVideoFond();
            }
        }

        return ['images' => array_map('basename', $images), 'videos' => array_map('basename', $videos)];
    }
}
