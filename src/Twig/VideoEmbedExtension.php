<?php

namespace App\Twig;

use App\Video\VideoEmbed;
use App\Video\VideoEmbedResolver;
use Twig\Attribute\AsTwigFunction;

final readonly class VideoEmbedExtension
{
    public function __construct(private VideoEmbedResolver $resolver)
    {
    }

    #[AsTwigFunction('video_embed')]
    public function videoEmbed(string $url): ?VideoEmbed
    {
        return $this->resolver->resolve($url);
    }
}
