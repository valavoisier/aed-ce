<?php

namespace App\Video;

use App\Enum\VideoOrientation;
use App\Enum\VideoProvider;

final readonly class VideoEmbed
{
    public function __construct(
        public VideoProvider $provider,
        public string $embedUrl,
        // Hauteur fixe (px) du lecteur quand le fournisseur ne s'adapte pas à un ratio imposé (null = 16:9).
        public ?int $height = null,
        public VideoOrientation $orientation = VideoOrientation::Landscape,
    ) {
    }

    public function isPortrait(): bool
    {
        return VideoOrientation::Portrait === $this->orientation;
    }
}
